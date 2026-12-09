<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Store;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Team;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Appointment::with(['store', 'supplier', 'files']);

        if ($request->filled('codigo_loja')) {
            $query->whereHas('store', function ($q) use ($request) {
                $q->where('codigo_loja', 'like', '%' . $request->codigo_loja . '%');
            });
        }

        if ($request->filled('nome_loja')) {
            $query->whereHas('store', function ($q) use ($request) {
                $q->where('nome_loja', 'like', '%' . $request->nome_loja . '%');
            });
        }

        if ($request->filled('transportadora')) {
            $query->whereHas('supplier', function ($q) use ($request) {
                $q->where('nome', 'like', '%' . $request->transportadora . '%');
            });
        }

        if ($request->filled('data')) {
            $query->whereDate('scheduled_date', $request->data);
        }

        // Cliente (Sonae / Lidl): os números dos botões contam com os outros filtros, mas sem o do cliente
        $porCliente = \App\Support\FiltroCliente::contar((clone $query)->get());
        \App\Support\FiltroCliente::aplicar($query, $request->cliente);

        $summaryQuery = clone $query;
        $summaryAppointments = $summaryQuery->get();

        $appointments = $query->orderBy('scheduled_date', 'desc')->paginate(20)->appends($request->query());

        $summary = [
            'total' => $summaryAppointments->count(),
            'today' => $summaryAppointments->filter(function ($appointment) {
                return $appointment->scheduled_date
                    && \Carbon\Carbon::parse($appointment->scheduled_date)->isToday();
            })->count(),
            'next_7_days' => $summaryAppointments->filter(function ($appointment) {
                return $appointment->scheduled_date
                    && \Carbon\Carbon::parse($appointment->scheduled_date)
                        ->betweenIncluded(now()->startOfDay(), now()->addDays(7)->endOfDay());
            })->count(),
            'scheduled' => $summaryAppointments->where('status', 'Agendado')->count(),
            'completed' => $summaryAppointments->where('status', 'Concluído')->count(),
            'cancelled' => $summaryAppointments->where('status', 'Cancelado')->count(),
        ];

        return view('backoffice.appointments.index', compact('appointments', 'summary', 'porCliente'));
    }


    public function create() {
        $stores = Store::all();
        $suppliers = Supplier::all();
        $teams = Team::all();
        return view('backoffice.appointments.create', compact('stores', 'suppliers', 'teams'));
    }

    public function store(Request $request) {
        $data = $request->all();
        $data['scheduled_date'] = $request->input('scheduled_date');
        $data['scheduled_time'] = $request->input('scheduled_time');

        $appointment = Appointment::create($data);

        // Salvar PDFs enviados
        if ($request->hasFile('pdfs')) {
            foreach ($request->file('pdfs') as $pdf) {
                $path = $pdf->store('appointment_pdfs', 'public');
                $appointment->files()->create([
                    'file_path' => $path,
                    'file_name' => $pdf->getClientOriginalName(),
                ]);
            }
        }

        flash(__('Agendamento criado com sucesso!'))->success();
        return redirect()->route('backoffice.appointments.index', ['page' => $request->input('page')]);
    }


    public function edit($id) {
        $appointment = Appointment::findOrFail($id);
        $stores = Store::all();
        $suppliers = Supplier::all();
        $teams = Team::all();
        $files = $appointment->files;
        return view('backoffice.appointments.edit', compact('appointment', 'stores', 'suppliers', 'teams', 'files'));
    }

    public function update(Request $request, $id) {
        $appointment = Appointment::findOrFail($id);
        $appointment->update($request->all());

        // Handle PDF upload
        if ($request->hasFile('pdfs')) {
            foreach ($request->file('pdfs') as $pdf) {
                $path = $pdf->store('appointment_pdfs', 'public');
                $appointment->files()->create([
                    'file_path' => $path,
                    'file_name' => $pdf->getClientOriginalName(),
                ]);
            }
        }

        flash(__('Agendamento atualizado com sucesso!'))->success();
        return redirect()->route('backoffice.appointments.index', ['page' => $request->input('page')]);
    }

    public function deleteFile($id)
    {
        $file = \App\Models\AppointmentFile::findOrFail($id);
        $appointmentId = $file->appointment_id;
        // Remove file from storage
        Storage::disk('public')->delete($file->file_path);
        $file->delete();
        flash(__('PDF removido com sucesso!'))->success();
        return redirect()->route('backoffice.appointments.edit', ['id' => $appointmentId]);
    }
    public function delete($id) {
        Appointment::findOrFail($id)->delete();
        flash(__('Agendamento apagado com sucesso!'))->success();
        return redirect()->route('backoffice.appointments.index');
    }

    public function show($id)
    {
        $appointment = Appointment::with(['store', 'supplier'])->findOrFail($id);
        return view('backoffice.appointments.show', compact('appointment'));
    }

}
