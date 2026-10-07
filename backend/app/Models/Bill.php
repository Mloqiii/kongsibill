<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Bill extends Model
{
 protected $fillable = ['user_id', 'title', 'total'];
 protected $casts = ['total' => 'decimal:2'];
 public function participants()
 {
 return $this->hasMany(Participant::class)->orderBy('id');
 }
}