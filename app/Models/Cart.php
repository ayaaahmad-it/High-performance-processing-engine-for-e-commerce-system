<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Expr\FuncCall;

class Cart extends Model
{
    protected $fillable = [
        'cart_id',
        'user_id'
    ];

  public function user(){
    return $this->belongsTo(User::class);
  }

  public function cartItems(){
    return $this->hasMany(CartItem::class);
  }
}
