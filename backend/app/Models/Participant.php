<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Participant extends Model
{
 protected $fillable = ['bill_id', 'name', 'amount', 'reference', 'status', 'paid_at'];
 protected $casts = [
 'amount' => 'decimal:2',
 'paid_at' => 'datetime',
 ];
 public function bill()
 {
 return $this->belongsTo(Bill::class);
 }
}