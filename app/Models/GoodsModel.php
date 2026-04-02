<?php

namespace App\Models;

use CodeIgniter\Model;

class GoodsModel extends Model
{
    protected $table         = 'gb_goods';
    protected $primaryKey    = 'no';
    protected $allowedFields = ['name', 'price', 'image_url'];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = '';
}
