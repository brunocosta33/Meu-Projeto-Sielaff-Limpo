<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Store;
use App\Models\Supplier;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use App\Models\Team;
use App\Models\Installation;

class InstallationController extends Controller
{   
    public function index()
    {
        $query = Installation::with(['store.photos', 'store.ibnFiles', 'team', 'pdfs']);

        // Filtro por código da loja
        if (request('codigo_loja')) {
            $query->whereHas('store', function($q) {
                $q->where('codigo_loja', 'like', '%' . request('codigo_loja') . '%');
            });
        }

        // Filtro por nome da loja
        if (request('nome_loja')) {
            $query->whereHas('store', function($q) {
                $q->where('nome_loja', 'like', '%' . request('nome_loja') . '%');
            });
        }

        // Filtro por equipa técnica
        if (request('team')) {
            $query->whereHas('team', function($q) {
                $q->where('nome', 'like', '%' . request('team') . '%');
            });
        }

        // Filtro por data
        if (request('data')) {
            $query->whereDate('scheduled_date', request('data'));
        }

        // Cliente (Sonae / Lidl): os números dos botões contam com os outros filtros, mas sem o do cliente
        $porCliente = \App\Support\FiltroCliente::contar((clone $query)->get());
        \App\Support\FiltroCliente::aplicar($query, request('cliente'));

        $summaryQuery = clone $query;
        $summaryInstallations = $summaryQuery->get();

        // Cartões do topo: filtram só a lista (os números dos cartões continuam a contar tudo)
        $estados = ['agendado' => 'Agendado', 'concluido' => 'Concluído', 'cancelado' => 'Cancelado'];
        if (isset($estados[request('estado')])) {
            $query->where('status', $estados[request('estado')]);
        }
        if (request('periodo') === 'hoje') {
            $query->whereDate('scheduled_date', now()->toDateString());
        } elseif (request('periodo') === '7dias') {
            $query->whereBetween('scheduled_date', [now()->toDateString(), now()->addDays(7)->toDateString()]);
        }

        $installations = $query->orderBy('scheduled_date', 'desc')->paginate(20)->appends(request()->query());

        $summary = [
            'total' => $summaryInstallations->count(),
            'today' => $summaryInstallations->filter(function ($installation) {
                return $installation->scheduled_date
                    && \Carbon\Carbon::parse($installation->scheduled_date)->isToday();
            })->count(),
            'next_7_days' => $summaryInstallations->filter(function ($installation) {
                return $installation->scheduled_date
                    && \Carbon\Carbon::parse($installation->scheduled_date)
                        ->betweenIncluded(now()->startOfDay(), now()->addDays(7)->endOfDay());
            })->count(),
            'scheduled' => $summaryInstallations->where('status', 'Agendado')->count(),
            'completed' => $summaryInstallations->where('status', 'Concluído')->count(),
            'cancelled' => $summaryInstallations->where('status', 'Cancelado')->count(),
        ];

        return view('backoffice.installations.index', compact('installations', 'summary', 'porCliente'));
    }

    public function create()
    {
        $stores = Store::all();
        $teams = Team::all();
        return view('backoffice.installations.create', compact('stores', 'teams'));
    }

    public function store(Request $request)
    {
        $this->validateFiles($request);

        $installation = Installation::create($request->all());

        $this->storeFiles($request, $installation);

        flash(__('Instalação criada com sucesso!'))->success();
        return redirect()->route('backoffice.installations.index');
    }
    public function update(Request $request, $id)
    {
        $this->validateFiles($request);

        $installation = Installation::findOrFail($id);
        $installation->update($request->all());

        $this->storeFiles($request, $installation);

        flash(__('Instalação atualizada com sucesso!'))->success();

        return redirect()->route('backoffice.installations.index', ['page' => $request->get('page')]);
    }


    public function edit(Installation $installation)
    {
        $stores = Store::all();
        $teams = Team::all();
        return view('backoffice.installations.edit', compact('installation', 'stores', 'teams'));
    }


    public function show(Installation $installation)
    {
        $installation->load(['store.photos', 'store.ibnFiles', 'team', 'pdfs']);

        return view('backoffice.installations.show', compact('installation'));
    }

    public function delete(Installation $installation)
    {
        $installation->delete();
        flash(__('Instalação apagada com sucesso!'))->success();
        return redirect()->route('backoffice.installations.index');
    }

        public function deletePdf($id)
    {
        $pdf = \App\Models\InstallationPdf::findOrFail($id);
        Storage::disk('public')->delete($pdf->file_path);
        $pdf->delete();
        flash(__('Ficheiro apagado com sucesso!'))->success();
        return back();
    }

    private function storeFiles(Request $request, Installation $installation): void
    {
        // "pdfs" = ficheiros relacionados; "pre_visita" = documento da pré-visita (fecha a pré-visita)
        foreach (['pdfs' => null, 'pre_visita' => \App\Models\InstallationPdf::TIPO_PRE_VISITA] as $campo => $tipo) {
            foreach ((array) $request->file($campo, []) as $file) {
                $path = $file->store('installations_files', 'public');

                \App\Models\InstallationPdf::create([
                    'installation_id' => $installation->id,
                    'file_path' => $path,
                    'file_name' => $file->getClientOriginalName(),
                    'tipo' => $tipo,
                ]);
            }
        }

        if ($request->hasFile('pre_visita')) {
            flash(__('Pré-visita fechada: o documento ficou anexado.'))->success();
        }
    }

    private function validateFiles(Request $request): void
    {
        $request->validate([
            'pdfs.*' => 'file|mimes:pdf,jpg,jpeg,png,gif,webp|max:10240',
            'pre_visita.*' => 'file|mimes:pdf,jpg,jpeg,png,gif,webp|max:10240',
        ]);
    }

}
