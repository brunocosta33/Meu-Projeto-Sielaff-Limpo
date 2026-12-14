<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RestrictTechnicianAccess
{
    private const ALLOWED_ROUTE_NAMES = [
        'backoffice.index',
        'backoffice.technical_requests.index',
        'backoffice.technical_requests.show',
        'backoffice.technical_requests.edit',
        'backoffice.technical_requests.update',
        'backoffice.technical_requests.files.delete',
        'backoffice.technical_requests.my_open',
        'backoffice.technical_requests.my_week',
        'backoffice.task_schedules.minhas',
        'backoffice.task_schedules.minhas.show',
        'backoffice.task_schedules.minhas.update',
        'backoffice.task_schedules.minhas.concluir_todas',
        'backoffice.stores.index',
        'backoffice.stores.file',
        'backoffice.parts.index',
        'backoffice.stock.items.image',
        'backoffice.stock.items.image.thumb',
        // Guias e consumos: a guia dele (PDF e Excel) e as peças gastas nos pedidos
        'backoffice.guias.index',
        'backoffice.guias.show',
        'backoffice.guias.ficheiro',
        'backoffice.guias.excel',
        'backoffice.guias.folha',
        'backoffice.guias.linhas.store',
        'backoffice.consumos.pecas',
        'backoffice.consumos.update',
        'backoffice.consumos.destroy',
        'backoffice.technical_requests.pecas.store',
        'backoffice.technical_requests.visitas.store',
        // A Minha Viatura: os quilómetros e a checklist do mês
        'backoffice.minha_viatura.index',
        'backoffice.minha_viatura.store',
        'backoffice.minha_viatura.foto.delete',
        'backoffice.viaturas.foto',
        'backoffice.viaturas.foto_km',
        'backoffice.viaturas.registo.pdf',
        'backoffice.viaturas.historico',
        'backoffice.hr.hotline.index',
        'backoffice.hr.piquete.index',
        'backoffice.hr.team.index',
        'backoffice.hr.calendar.events',
        'backoffice.hr.vacations.index',
        'backoffice.hr.absences.events',
        'backoffice.hr.absences.document',
        'backoffice.hr.holidays.index',
        'backoffice.hr.timebank.index',
        'backoffice.hr.timebank.store',
        'backoffice.hr.timebank.files.store',
        'backoffice.hr.timebank.files.show',
        'backoffice.hr.timebank.files.delete',
        'backoffice.hr.expenses.index',
        'backoffice.hr.expenses.export',
        'backoffice.hr.expenses.store',
        'backoffice.hr.expenses.update',
        'backoffice.hr.expenses.destroy',
        'backoffice.hr.expenses.files.store',
        'backoffice.hr.expenses.files.show',
        'backoffice.hr.expenses.files.delete',
        'backoffice.hr.holidays.events',
        'backoffice.documents.index',
        'backoffice.documents.read',
        'backoffice.documents.view',
        'backoffice.documents.download',
        'backoffice.documents.zip',
        'backoffice.documents.store',
        'backoffice.documents.edit',
        'backoffice.documents.update',
        'backoffice.documents.destroy',
        'backoffice.documents.permissions',
        'backoffice.profile.index',
        'backoffice.myprofile.index',
        'backoffice.profile.change-password',
        'backoffice.profile.change-password.save',
        'user.locale',
    ];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user || !$user->hasRole('user')) {
            return $next($request);
        }

        $routeName = optional($request->route())->getName();

        if ($routeName && in_array($routeName, self::ALLOWED_ROUTE_NAMES, true)) {
            return $next($request);
        }

        abort(403, __('Não tem acesso a esta área.'));
    }
}
