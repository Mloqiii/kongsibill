<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bill extends Model
{
    protected $fillable = ['user_id', 'title', 'total', 'due_on', 'items', 'extras', 'share_token'];

    protected $casts = [
        'total' => 'decimal:2',
        'extras' => 'decimal:2',
        'due_on' => 'date:Y-m-d',
        'items' => 'array',
    ];

    public function participants()
    {
        return $this->hasMany(Participant::class)->orderBy('id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** What the web page needs. Safe to show to anyone with the share link. */
    public function summary(): array
    {
        return [
            'title' => $this->title,
            'total' => $this->total,
            'due_on' => $this->due_on?->toDateString(),
            'items' => $this->items,
            'extras' => $this->extras,
            'participants' => $this->participants->map(fn (Participant $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'amount' => $p->amount,
                'reference' => $p->reference,
                'status' => $p->status,
                'method' => $p->method,
                'paid_at' => $p->paid_at?->toIso8601String(),
            ])->all(),
        ];
    }
}
