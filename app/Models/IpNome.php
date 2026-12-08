<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** O nome de um endereço IP na página de acessos ("Escritório", "Casa do Bruno"...). */
class IpNome extends Model
{
    protected $table = 'ip_nomes';

    protected $fillable = ['ip_address', 'nome', 'user_id'];
}
