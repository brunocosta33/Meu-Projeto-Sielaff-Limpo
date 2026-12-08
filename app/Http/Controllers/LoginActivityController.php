<?php

namespace App\Http\Controllers;

use App\Models\IpNome;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoginActivityController extends Controller
{
    public function __construct(){
        $this->middleware(['auth', 'isActive']);
    }

    public function index(Request $request){
        $loginActivities = DB::table('login_activities')->join('users', 'users.id', '=', 'login_activities.user_id')
                        ->leftJoin('ip_nomes', 'ip_nomes.ip_address', '=', 'login_activities.ip_address')
                        ->select('login_activities.*', 'users.name', 'ip_nomes.nome as ip_nome')
                        ->when($request->local === 'desconhecido', fn ($q) => $q->whereNull('ip_nomes.id'))
                        ->when(filled($request->local) && $request->local !== 'desconhecido', fn ($q) => $q->where('ip_nomes.nome', $request->local))
                        ->when(in_array($request->tipo, ['login', 'logout'], true), fn ($q) => $q->where('login_activities.tipo', $request->tipo))
                        ->when($request->filled('user_id'), fn ($q) => $q->where('login_activities.user_id', $request->user_id))
                        ->orderByDesc('login_activities.created_at')->orderByDesc('login_activities.id')
                        ->paginate(30)->withQueryString();

        $users = DB::table('users')->whereNull('deleted_at')->orderBy('name')->get(['id', 'name']);

        $ipNomes = IpNome::orderBy('nome')->orderBy('ip_address')->get();

        return view('backoffice.login-activity.index', compact('loginActivities', 'users', 'ipNomes'));
    }

    /** Dar (ou tirar, com o nome vazio) um nome a um endereço IP. */
    public function nomearIp(Request $request)
    {
        $dados = $request->validate([
            'ip' => ['required', 'ip'],
            'nome' => ['nullable', 'string', 'max:60'],
        ]);
        $nome = trim((string) ($dados['nome'] ?? ''));

        if ($nome === '') {
            IpNome::where('ip_address', $dados['ip'])->delete();
        } else {
            IpNome::updateOrCreate(['ip_address' => $dados['ip']], ['nome' => $nome, 'user_id' => $request->user()->id]);
        }

        flash($nome === '' ? __('O IP :ip ficou sem nome.', ['ip' => $dados['ip']]) : __('O IP :ip passou a chamar-se «:nome».', ['ip' => $dados['ip'], 'nome' => $nome]))->success();

        return redirect()->back();
    }
}
