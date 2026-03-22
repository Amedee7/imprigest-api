<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NoteClient extends Model
{
    protected $fillable = ['client_id', 'user_id', 'contenu'];

    protected static function booted(): void
    {
        static::creating(function (NoteClient $note) {
            if (auth()->check()) {
                $note->user_id = auth()->id();
            }
        });
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
