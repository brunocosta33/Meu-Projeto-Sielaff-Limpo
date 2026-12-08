<?php

namespace App\Models;
use Illuminate\Support\Facades\DB;

/** Logótipo, fundo e configurações: lidos uma vez por pedido (o menu e a barra de topo pediam-nos 6 vezes). */
class Base{

    private static array $memo = [];

    public static  function logo(){
      return self::$memo['logo'] ??= DB::table('images')->where('type','like','logo')->whereNull('deleted_at')->orderBy('created_at', 'desc')->first();
    }

    public static  function bg()
    {
      return self::$memo['bg'] ??= DB::table('images')->where('type','like','bg')->whereNull('deleted_at')->orderBy('created_at', 'desc')->first();
    }

    public static  function configs(){
      return self::$memo['configs'] ??= DB::table('configurations')->orderBy('created_at', 'desc')->first();
    }
}
