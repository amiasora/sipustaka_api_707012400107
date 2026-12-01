<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BookController extends Controller
{
    public function index()
    {
        return response()->json(Book::latest()->get());
    }

    public function store(StoreBookRequest $request)
    {
        $data = $request->validated();
        $newCover = $this->storeCover($request->file('cover'));
        $data['cover'] = $newCover;

        try {
            $book = Book::create($data);
        } catch (Throwable $error) {
            $this->deleteCover($newCover);
            throw $error;
        }

        return response()->json($book, 201);
    }

    public function show(string $id)
    {
        return response()->json($this->findBook($id));
    }

    public function cover(string $id)
    {
        $book = $this->findBook($id);
        $disk = Storage::disk('local');

        if (! $book->cover || ! $disk->exists($book->cover)) {
            abort(404, 'Cover buku tidak ditemukan');
        }

        return response()->file($disk->path($book->cover));
    }

    public function update(UpdateBookRequest $request, string $id)
    {
        $book = $this->findBook($id);
        $data = $request->validated();
        $oldCover = $book->cover;
        $newCover = $this->storeCover($request->file('cover'));

        unset($data['cover']);

        if ($newCover !== null) {
            $data['cover'] = $newCover;
        }

        try {
            $book->update($data);
        } catch (Throwable $error) {
            $this->deleteCover($newCover);
            throw $error;
        }

        if ($newCover !== null) {
            $this->deleteCover($oldCover);
        }

        return response()->json($book->refresh());
    }

    public function destroy(string $id)
    {
        $book = $this->findBook($id);
        $book->delete();
        $this->deleteCover($book->cover);

        return response()->json(['message' => 'Buku berhasil dihapus']);
    }

    private function findBook(string $id): Book
    {
        $book = Book::find($id);

        if (! $book) {
            abort(404, 'Buku tidak ditemukan');
        }

        return $book;
    }

    private function storeCover(?UploadedFile $cover): ?string
    {
        if ($cover === null) {
            return null;
        }

        $path = $cover->store('book-covers', 'local');

        if ($path === false) {
            abort(500, 'Cover gagal disimpan');
        }

        return $path;
    }

    private function deleteCover(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('local')->delete($path);
        }
    }
}
