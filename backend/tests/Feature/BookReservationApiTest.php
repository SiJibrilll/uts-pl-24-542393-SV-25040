<?php

use App\Models\Book;
use App\Models\BookReservation;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
});

test('AC-1: pengguna terautentikasi dapat mereservasi buku dengan stok >= 2 dan stok berkurang 1', function () {
    $book = Book::factory()->create(['stock' => 5]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson("/api/books/{$book->id}/reservations", [
            'notes' => 'Diambil sore hari pukul 16.00 WIB',
        ]);

    $response->assertStatus(201)
        ->assertJson([
            'success' => true,
            'data' => [
                'user_id' => $this->user->id,
                'book_id' => $book->id,
                'notes' => 'Diambil sore hari pukul 16.00 WIB',
            ],
        ])
        ->assertJsonStructure([
            'success',
            'message',
            'data' => ['id', 'user_id', 'book_id', 'notes', 'reserved_at', 'expires_at', 'book'],
        ]);

    expect($book->fresh()->stock)->toBe(4);

    $reservation = BookReservation::where('user_id', $this->user->id)
        ->where('book_id', $book->id)
        ->first();

    expect($reservation)->not->toBeNull()
        ->and((int) $reservation->reserved_at->diffInHours($reservation->expires_at))->toBe(48);
});

test('AC-2: permintaan reservasi ke-4 oleh pengguna yang sama ditolak 422 karena batas kuota 3', function () {
    $books = Book::factory()->count(4)->create(['stock' => 5]);

    for ($i = 0; $i < 3; $i++) {
        $this->actingAs($this->user, 'sanctum')
            ->postJson("/api/books/{$books[$i]->id}/reservations")
            ->assertStatus(201);
    }

    $fourthResponse = $this->actingAs($this->user, 'sanctum')
        ->postJson("/api/books/{$books[3]->id}/reservations");

    $fourthResponse->assertStatus(422)
        ->assertJson(['success' => false])
        ->assertJsonStructure(['success', 'message', 'errors' => ['reservation']]);

    expect($books[3]->fresh()->stock)->toBe(5)
        ->and(BookReservation::where('user_id', $this->user->id)->count())->toBe(3);
});

test('AC-3: reservasi buku dengan stok <= 1 ditolak 422 demi stok pengaman pembeli walk-in', function () {
    $lastCopyBook = Book::factory()->create(['stock' => 1]);
    $outOfStockBook = Book::factory()->create(['stock' => 0]);

    $this->actingAs($this->user, 'sanctum')
        ->postJson("/api/books/{$lastCopyBook->id}/reservations")
        ->assertStatus(422)
        ->assertJson(['success' => false])
        ->assertJsonStructure(['success', 'message', 'errors' => ['stock']]);

    $this->actingAs($this->user, 'sanctum')
        ->postJson("/api/books/{$outOfStockBook->id}/reservations")
        ->assertStatus(422)
        ->assertJson(['success' => false])
        ->assertJsonStructure(['success', 'message', 'errors' => ['stock']]);

    expect($lastCopyBook->fresh()->stock)->toBe(1)
        ->and($outOfStockBook->fresh()->stock)->toBe(0)
        ->and(BookReservation::count())->toBe(0);
});

test('AC-4: reservasi duplikat pada buku yang sama ditolak 422 dan dicegah constraint unik database', function () {
    $book = Book::factory()->create(['stock' => 5]);

    $this->actingAs($this->user, 'sanctum')
        ->postJson("/api/books/{$book->id}/reservations")
        ->assertStatus(201);

    $this->actingAs($this->user, 'sanctum')
        ->postJson("/api/books/{$book->id}/reservations")
        ->assertStatus(422)
        ->assertJson(['success' => false])
        ->assertJsonStructure(['success', 'message', 'errors' => ['book_id']]);

    expect($book->fresh()->stock)->toBe(4);

    expect(fn () => BookReservation::create([
        'user_id' => $this->user->id,
        'book_id' => $book->id,
        'reserved_at' => now(),
        'expires_at' => now()->addHours(48),
    ]))->toThrow(QueryException::class);
});

test('AC-5: pengguna dapat melihat dan membatalkan reservasinya sendiri sementara pengguna lain ditolak 403', function () {
    $book = Book::factory()->create(['stock' => 5]);
    $otherUser = User::factory()->create();

    $createResponse = $this->actingAs($this->user, 'sanctum')
        ->postJson("/api/books/{$book->id}/reservations", [
            'notes' => 'Ambil besok pagi',
        ]);

    $createResponse->assertStatus(201);
    $reservationId = $createResponse->json('data.id');

    $this->actingAs($this->user, 'sanctum')
        ->getJson('/api/reservations')
        ->assertStatus(200)
        ->assertJson([
            'success' => true,
            'total' => 1,
            'max_quota' => 3,
        ]);

    $this->actingAs($otherUser, 'sanctum')
        ->deleteJson("/api/reservations/{$reservationId}")
        ->assertStatus(403);

    expect($book->fresh()->stock)->toBe(4);

    $this->actingAs($this->user, 'sanctum')
        ->deleteJson("/api/reservations/{$reservationId}")
        ->assertStatus(200)
        ->assertJson(['success' => true]);

    expect($book->fresh()->stock)->toBe(5)
        ->and(BookReservation::find($reservationId))->toBeNull();
});

test('mengakses endpoint reservasi tanpa autentikasi mengembalikan status 401', function () {
    $this->getJson('/api/reservations')->assertStatus(401);
});
