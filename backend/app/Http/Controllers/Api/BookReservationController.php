<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookReservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class BookReservationController extends Controller
{
    /**
     * GET /api/reservations — Daftar reservasi aktif milik pengguna yang sedang login.
     */
    public function index(Request $request): JsonResponse
    {
        $reservations = BookReservation::with('book')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('reserved_at')
            ->get();

        return response()->json([
            'success' => true,
            'total' => $reservations->count(),
            'max_quota' => BookReservation::MAX_ACTIVE_PER_USER,
            'data' => $reservations,
        ], 200);
    }

    /**
     * POST /api/books/{book}/reservations — Membuat reservasi buku baru secara atomik.
     */
    public function store(Request $request, Book $book): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'notes' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi data reservasi gagal.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $user = $request->user();
        $notes = $validator->validated()['notes'] ?? null;

        $result = DB::transaction(function () use ($user, $book, $notes): array {
            $lockedBook = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();

            $alreadyReserved = BookReservation::where('user_id', $user->id)
                ->where('book_id', $lockedBook->id)
                ->exists();

            if ($alreadyReserved) {
                return [
                    'status' => 422,
                    'payload' => [
                        'success' => false,
                        'message' => 'Anda sudah memiliki reservasi aktif untuk buku ini.',
                        'errors' => [
                            'book_id' => ['Anda sudah mereservasi buku ini.'],
                        ],
                    ],
                ];
            }

            $activeCount = BookReservation::where('user_id', $user->id)->count();

            if ($activeCount >= BookReservation::MAX_ACTIVE_PER_USER) {
                return [
                    'status' => 422,
                    'payload' => [
                        'success' => false,
                        'message' => 'Batas maksimal 3 reservasi aktif telah tercapai.',
                        'errors' => [
                            'reservation' => ['Anda sudah mencapai batas maksimal 3 reservasi aktif.'],
                        ],
                    ],
                ];
            }

            if ($lockedBook->stock <= BookReservation::MIN_WALK_IN_BUFFER_STOCK) {
                return [
                    'status' => 422,
                    'payload' => [
                        'success' => false,
                        'message' => 'Stok buku tidak mencukupi untuk reservasi (minimal 1 eksemplar dicadangkan untuk pembeli langsung).',
                        'errors' => [
                            'stock' => ['Buku tidak dapat direservasi karena stok tersisa 1 atau habis.'],
                        ],
                    ],
                ];
            }

            $lockedBook->decrement('stock');

            $now = now();
            $reservation = BookReservation::create([
                'user_id' => $user->id,
                'book_id' => $lockedBook->id,
                'notes' => $notes,
                'reserved_at' => $now,
                'expires_at' => $now->copy()->addHours(BookReservation::EXPIRATION_HOURS),
            ]);

            $reservation->load('book');

            Log::info('Reservasi buku berhasil dibuat', [
                'who' => $user->id,
                'action' => 'create_book_reservation',
                'reservation_id' => $reservation->id,
                'book_id' => $lockedBook->id,
                'remaining_stock' => $lockedBook->fresh()->stock,
            ]);

            return [
                'status' => 201,
                'payload' => [
                    'success' => true,
                    'message' => 'Reservasi buku berhasil dibuat.',
                    'data' => $reservation,
                ],
            ];
        });

        return response()->json($result['payload'], $result['status']);
    }

    /**
     * DELETE /api/reservations/{reservation} — Membatalkan reservasi dan mengembalikan stok.
     */
    public function destroy(Request $request, BookReservation $reservation): JsonResponse
    {
        if ($reservation->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki izin untuk membatalkan reservasi pengguna lain.',
            ], 403);
        }

        DB::transaction(function () use ($request, $reservation): void {
            $lockedBook = Book::whereKey($reservation->book_id)->lockForUpdate()->first();
            if ($lockedBook) {
                $lockedBook->increment('stock');
            }

            $reservationId = $reservation->id;
            $bookId = $reservation->book_id;
            $reservation->delete();

            Log::info('Reservasi buku dibatalkan dan stok dikembalikan', [
                'who' => $request->user()->id,
                'action' => 'cancel_book_reservation',
                'reservation_id' => $reservationId,
                'book_id' => $bookId,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Reservasi buku berhasil dibatalkan dan stok telah dikembalikan.',
        ], 200);
    }
}
