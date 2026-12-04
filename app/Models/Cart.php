<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    /**
     * @var array
     */
    protected $fillable = ['customer_id', 'product_id', 'qty'];

    /**
     * @return void
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return void
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
