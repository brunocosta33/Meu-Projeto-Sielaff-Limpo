<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoginActivityController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\RolesController;
use App\Http\Controllers\PermissionsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WarrantyCaseController;
use App\Http\Controllers\ConfigurationsController;
use App\Http\Controllers\Frontoffice\HomeController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\MailController;
use App\Http\Controllers\ImagesController;


use App\Http\Controllers\StateController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeadHistoryController;
use App\Http\Controllers\ReturnTextController;

use App\Http\Controllers\SupplierController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\BoardTaskController;
use App\Http\Controllers\HotlineChecklistController;
use App\Http\Controllers\TaskScheduleController;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\MachineController;
use App\Http\Controllers\PartCatalogController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockImportController;
use App\Http\Controllers\ToolDeliveryController;
use App\Http\Controllers\TechnicalRequestController;
use App\Http\Controllers\GuiaController;
use App\Http\Controllers\ConsumoPecaController;
use App\Http\Controllers\VisitaPedidoController;
use App\Http\Controllers\ViaturaController;
use App\Http\Controllers\MinhaViaturaController;
use App\Http\Controllers\TechnicalScheduleController;
use App\Http\Controllers\InstallationController;
use App\Http\Controllers\TechnicianController;
use App\Http\Controllers\HrController;
use App\Http\Controllers\HrVacationController;
use App\Http\Controllers\HrHolidayController;
use App\Http\Controllers\HrAbsenceController;
use App\Http\Controllers\HrTimeBankController;
use App\Http\Controllers\HrExpenseController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\StoreMaintenanceController;










Route::get('/clear', function () {
    Artisan::call('optimize:clear');
    return 'Routes cache has clear successfully !';
});

Auth::routes();
Route::post('/language-switch', [LanguageController::class, 'languageSwitch'])->name('language.switch');
//Route::get('/', [HomeController::class, 'index'])->name('frontoffice.index');
Route::get('/', function () {
    return redirect()->route('backoffice.index'); // ou 'login' se preferires ir para a página de login
});


//Route::get('/flyer/{slug}', [FlyerController::class, 'show'])->name('frontoffice.flyer.show');


//Route::get('/', [DashboardController::class, 'index'])->name('backoffice.index')->middleware('auth');



Route::group(['middleware' => ['auth', 'restrictTechnicianAccess']], function () {


    Route::get('/backoffice', [DashboardController::class, 'index'])->name('backoffice.index')->middleware('auth');



    // API para buscar máquinas de uma loja
    Route::get('/api/machines/by-store/{storeId}', [MachineController::class, 'getByStore'])
        ->name('api.machines.byStore');

    // Machines (Máquinas / Números de série por loja)
    Route::prefix('backoffice/machines')->name('backoffice.machines.')->group(function () {
        Route::get('/', [MachineController::class, 'index'])->name('index');          // Listar máquinas
        Route::get('/{id}/historico', [MachineController::class, 'history'])->name('history'); // Histórico da máquina
        Route::get('/create', [MachineController::class, 'create'])->name('create');  // Formulário nova máquina
        Route::post('/', [MachineController::class, 'store'])->name('store');         // Gravar nova máquina
        Route::get('/{id}/edit', [MachineController::class, 'edit'])->name('edit');   // Editar máquina
        Route::put('/{id}', [MachineController::class, 'update'])->name('update');    // Atualizar máquina
        Route::delete('/{id}', [MachineController::class, 'destroy'])->name('destroy'); // Apagar máquina
    });

    //task schedules
    Route::prefix('backoffice/task-schedules')->group(function () {
        Route::get('/', [TaskScheduleController::class, 'index'])->name('backoffice.task_schedules.index');
        Route::get('/create', [TaskScheduleController::class, 'create'])->name('backoffice.task_schedules.create');
        Route::post('/', [TaskScheduleController::class, 'store'])->name('backoffice.task_schedules.store');
        Route::get('/{id}/edit', [TaskScheduleController::class, 'edit'])->name('backoffice.task_schedules.edit');
        Route::put('/{id}', [TaskScheduleController::class, 'update'])->name('backoffice.task_schedules.update');
        Route::delete('/{id}', [TaskScheduleController::class, 'destroy'])->name('backoffice.task_schedules.destroy');
        Route::get('/minhas-tarefas', [TaskScheduleController::class, 'minhasTarefas'])->name('backoffice.task_schedules.minhas');
        Route::get('/tasksSchedules/create/store/getTaskDescription', [TaskScheduleController::class, 'getTaskDescription'])->name('backoffice.tasksSchedules.getDescription');
        Route::get('/get-description', [TaskScheduleController::class, 'getTaskDescription'])
            ->name('backoffice.task_schedules.getDescription');
        Route::get('/{id}', [TaskScheduleController::class, 'show'])->name('backoffice.task_schedules.show');
        Route::get('/minhas/{id}', [TaskScheduleController::class, 'showMinhas'])->name('backoffice.task_schedules.minhas.show');
        Route::put('/minhas/{id}', [TaskScheduleController::class, 'updateMinhas'])->name('backoffice.task_schedules.minhas.update');
        Route::put('/minhas/{id}/concluir-todas', [TaskScheduleController::class, 'concluirTodasOcorrencias'])->name('backoffice.task_schedules.minhas.concluir_todas');
    });



    Route::prefix('backoffice/tasks')->group(function () {
        Route::get('/', [TaskController::class, 'index'])->name('backoffice.tasks.index');
        Route::get('/create', [TaskController::class, 'create'])->name('backoffice.tasks.create');
        Route::post('/', [TaskController::class, 'store'])->name('backoffice.tasks.store');
        Route::get('/{task}/edit', [TaskController::class, 'edit'])->name('backoffice.tasks.edit');
        Route::put('/{task}', [TaskController::class, 'update'])->name('backoffice.tasks.update');
        Route::delete('/{task}', [TaskController::class, 'destroy'])->name('backoffice.tasks.destroy');
    });


    //Installations
    Route::prefix('backoffice/installations')->group(function () {
        Route::get('/', [InstallationController::class, 'index'])->name('backoffice.installations.index');
        Route::get('/create', [InstallationController::class, 'create'])->name('backoffice.installations.create');
        Route::get('/{installation}/edit', [InstallationController::class, 'edit'])->name('backoffice.installations.edit');
        Route::put('/{installation}', [InstallationController::class, 'update'])->name('backoffice.installations.update');
        Route::post('/', [InstallationController::class, 'store'])->name('backoffice.installations.store');
        Route::get('/{installation}', [InstallationController::class, 'show'])->name('backoffice.installations.show');
        Route::get('/{installation}/delete', [InstallationController::class, 'delete'])->name('backoffice.installations.delete');
        Route::delete('pdfs/{pdf}', [App\Http\Controllers\InstallationController::class, 'deletePdf'])->name('backoffice.installations.pdfs.delete');
    });


    //My Tasks
    Route::prefix('backoffice/mytasks')->group(function () {
        Route::get('/', [TaskController::class, 'myTasks'])->name('backoffice.mytasks.index');
        Route::get('/{task}/show', [TaskController::class, 'show'])->name('backoffice.mytasks.show');
        Route::put('/{task}/update-status', [TaskController::class, 'updateStatus'])->name('backoffice.mytasks.updateStatus');
    });


    //Appointments
    Route::prefix('appointments')->group(function () {
        Route::get('/', [AppointmentController::class, 'index'])->name('backoffice.appointments.index');
        Route::get('/create', [AppointmentController::class, 'create'])->name('backoffice.appointments.create');
        Route::post('/store', [AppointmentController::class, 'store'])->name('backoffice.appointments.store');
        Route::get('/{id}/edit', [AppointmentController::class, 'edit'])->name('backoffice.appointments.edit');
        Route::get('/appointments/{id}/show', [AppointmentController::class, 'show'])->name('backoffice.appointments.show');
        Route::post('/{id}/update', [AppointmentController::class, 'update'])->name('backoffice.appointments.update');
        Route::get('/{id}/delete', [AppointmentController::class, 'delete'])->name('backoffice.appointments.delete');
        Route::delete('files/{file}', [App\Http\Controllers\AppointmentController::class, 'deleteFile'])->name('backoffice.appointments.files.delete');
    });



    //suppliers
    Route::prefix('suppliers')->group(function () {
        Route::get('/', [SupplierController::class, 'index'])->name('backoffice.suppliers.index');
        Route::get('/create', [SupplierController::class, 'create'])->name('backoffice.suppliers.create');
        Route::post('/store', [SupplierController::class, 'store'])->name('backoffice.suppliers.store');
        Route::get('/{id}', [SupplierController::class, 'show'])->name('backoffice.suppliers.show');
        Route::get('/{id}/edit', [SupplierController::class, 'edit'])->name('backoffice.suppliers.edit');
        Route::get('/{id}/delete', [SupplierController::class, 'delete'])->name('backoffice.suppliers.delete');
        Route::post('{id}/update', [SupplierController::class, 'update'])->name('backoffice.suppliers.update')->middleware(['auth']);
    });
    //teams
    Route::prefix('teams')->group(function () {
        Route::get('/', [TeamController::class, 'index'])->name('backoffice.teams.index');
        Route::get('/create', [TeamController::class, 'create'])->name('backoffice.teams.create');
        Route::post('/store', [TeamController::class, 'store'])->name('backoffice.teams.store');
        Route::get('/{id}/edit', [TeamController::class, 'edit'])->name('backoffice.teams.edit');
        Route::post('/{id}/update', [TeamController::class, 'update'])->name('backoffice.teams.update');
        Route::get('/{id}/delete', [TeamController::class, 'delete'])->name('backoffice.teams.delete');
    });


    //Stores
    Route::prefix('stores')->group(function () {
        Route::get('/', [StoreController::class, 'index'])->name('backoffice.stores.index');
        Route::get('/create', [StoreController::class, 'create'])->name('backoffice.stores.create');
        Route::post('/store', [StoreController::class, 'store'])->name('backoffice.stores.store');
        Route::get('/{id}/edit', [StoreController::class, 'edit'])->name('backoffice.stores.edit');
        Route::post('/{id}/update', [StoreController::class, 'update'])->name('backoffice.stores.update');
        Route::get('/{id}/delete', [StoreController::class, 'delete'])->name('backoffice.stores.delete');
        Route::get('/ficheiros/{file}', [StoreController::class, 'file'])->name('backoffice.stores.file');
    });

    // Manutenções anuais obrigatórias por loja
    Route::prefix('backoffice/manutencoes')->name('backoffice.maintenances.')->middleware('role:admin')->group(function () {
        Route::get('/', [StoreMaintenanceController::class, 'index'])->name('index');
        Route::post('/', [StoreMaintenanceController::class, 'store'])->name('store');
        Route::put('/{id}', [StoreMaintenanceController::class, 'update'])->name('update');
        Route::delete('/{id}', [StoreMaintenanceController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/feita', [StoreMaintenanceController::class, 'markDone'])->name('done');
        Route::post('/passar-ao-tecnico', [StoreMaintenanceController::class, 'assign'])->name('assign');
        Route::get('/exportar', [StoreMaintenanceController::class, 'export'])->name('export');
        Route::get('/exportar/zip', [StoreMaintenanceController::class, 'exportZip'])->name('export.zip');
        Route::delete('/registo/{record}', [StoreMaintenanceController::class, 'undo'])->name('undo');
        Route::post('/registo/{record}/anexos', [StoreMaintenanceController::class, 'attachFiles'])->name('files.store');
        Route::get('/registo/{record}/fotografias-pdf', [StoreMaintenanceController::class, 'photosPdf'])->name('photos.pdf');
        Route::get('/anexo/{file}', [StoreMaintenanceController::class, 'file'])->name('file');
        Route::get('/anexo/{file}/miniatura', [StoreMaintenanceController::class, 'thumb'])->name('file.thumb');
        Route::delete('/anexo/{file}', [StoreMaintenanceController::class, 'deleteFile'])->name('file.delete');
    });

    // Guias e consumos: as guias dos técnicos (PDF e Excel "Saída de stock") e as peças gastas nos pedidos
    Route::prefix('backoffice/guias')->name('backoffice.guias.')->group(function () {
        Route::get('/', [GuiaController::class, 'index'])->name('index');
        Route::post('/', [GuiaController::class, 'store'])->name('store');
        Route::get('/ficheiro/{ficheiro}', [GuiaController::class, 'file'])->name('ficheiro');
        Route::delete('/ficheiro/{ficheiro}', [GuiaController::class, 'deleteFile'])->name('ficheiro.delete');
        Route::get('/{guia}', [GuiaController::class, 'show'])->name('show');
        Route::put('/{guia}', [GuiaController::class, 'update'])->name('update');
        Route::post('/{guia}/ficheiros', [GuiaController::class, 'addFiles'])->name('ficheiros.store');
        Route::get('/{guia}/excel', [GuiaController::class, 'excel'])->name('excel');
        Route::get('/{guia}/folha', [GuiaController::class, 'folha'])->name('folha');
        Route::post('/{guia}/linhas', [GuiaController::class, 'addLine'])->name('linhas.store');
    });
    Route::get('backoffice/consumos/pecas', [ConsumoPecaController::class, 'pesquisar'])->name('backoffice.consumos.pecas');
    Route::post('backoffice/technical-requests/{id}/pecas', [ConsumoPecaController::class, 'adicionarAoPedido'])->name('backoffice.technical_requests.pecas.store');
    // "Estive lá, falta voltar": a visita em que o pedido não ficou concluído
    Route::post('backoffice/technical-requests/{id}/visitas', [VisitaPedidoController::class, 'store'])->name('backoffice.technical_requests.visitas.store');
    // Viaturas: os quilómetros e a checklist de cada mês (o técnico em "A Minha Viatura", o escritório em "Viaturas")
    Route::get('backoffice/minha-viatura', [MinhaViaturaController::class, 'index'])->name('backoffice.minha_viatura.index');
    Route::post('backoffice/minha-viatura/{viatura}', [MinhaViaturaController::class, 'store'])->name('backoffice.minha_viatura.store');
    Route::delete('backoffice/minha-viatura/foto/{foto}', [MinhaViaturaController::class, 'apagarFoto'])->name('backoffice.minha_viatura.foto.delete');
    Route::get('backoffice/viaturas/foto/{foto}', [MinhaViaturaController::class, 'foto'])->name('backoffice.viaturas.foto');
    Route::get('backoffice/viaturas/registo/{registo}/conta-km', [MinhaViaturaController::class, 'fotoKm'])->name('backoffice.viaturas.foto_km');
    Route::get('backoffice/viaturas/registo/{registo}/pdf', [ViaturaController::class, 'pdf'])->name('backoffice.viaturas.registo.pdf');
    Route::get('backoffice/viaturas/pdf-mes', [ViaturaController::class, 'pdfMes'])->name('backoffice.viaturas.pdf_mes');
    Route::get('backoffice/viaturas', [ViaturaController::class, 'index'])->name('backoffice.viaturas.index');
    Route::post('backoffice/viaturas', [ViaturaController::class, 'store'])->name('backoffice.viaturas.store');
    Route::put('backoffice/viaturas/{viatura}', [ViaturaController::class, 'update'])->name('backoffice.viaturas.update');
    Route::get('backoffice/viaturas/{viatura}/historico', [ViaturaController::class, 'historico'])->name('backoffice.viaturas.historico');
    Route::patch('backoffice/consumos/{consumo}', [ConsumoPecaController::class, 'atualizar'])->name('backoffice.consumos.update');
    Route::delete('backoffice/consumos/{consumo}', [ConsumoPecaController::class, 'apagar'])->name('backoffice.consumos.destroy');

    // Assistência > Fora da Garantia: cotações e ordens de compra (Coordenador e Country Manager)
    Route::prefix('backoffice/fora-garantia')->name('backoffice.warranty.')->middleware('hr.access:warranty')->group(function () {
        Route::get('/', [WarrantyCaseController::class, 'index'])->name('index');
        Route::get('/exportar', [WarrantyCaseController::class, 'export'])->name('export');
        Route::get('/novo', [WarrantyCaseController::class, 'create'])->name('create');
        Route::post('/', [WarrantyCaseController::class, 'store'])->name('store');
        Route::get('/fotos/{photo}', [WarrantyCaseController::class, 'photo'])->name('photo');
        Route::delete('/fotos/{photo}', [WarrantyCaseController::class, 'deletePhoto'])->name('photo.delete');
        Route::get('/{id}', [WarrantyCaseController::class, 'show'])->name('show');
        Route::put('/{id}', [WarrantyCaseController::class, 'update'])->name('update');
        Route::delete('/{id}', [WarrantyCaseController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/passo/{bloco}/{metade}', [WarrantyCaseController::class, 'saveStep'])->name('step.save');
        Route::delete('/{id}/passo/{bloco}/{metade}', [WarrantyCaseController::class, 'clearStep'])->name('step.clear');
        Route::post('/{id}/fotos', [WarrantyCaseController::class, 'addPhotos'])->name('photos.store');
        Route::post('/{id}/situacao', [WarrantyCaseController::class, 'addNote'])->name('notes.store');
        Route::get('/{id}/documento/{tipo}', [WarrantyCaseController::class, 'document'])->name('document');
        Route::post('/{id}/documento/{tipo}', [WarrantyCaseController::class, 'replaceDocument'])->name('document.replace');
    });

    // Documentação (manuais e especificações): acesso por função, definido pelo Coordenador (ver DocumentAccess)
    Route::prefix('backoffice/documentacao')->name('backoffice.documents.')->group(function () {
        Route::get('/', [DocumentController::class, 'index'])->name('index');
        Route::get('/exportar', [DocumentController::class, 'zip'])->name('zip');
        Route::get('/{id}/ver', [DocumentController::class, 'read'])->name('read');
        Route::get('/{id}/abrir', [DocumentController::class, 'view'])->name('view');
        Route::get('/{id}/descarregar', [DocumentController::class, 'download'])->name('download');

        Route::put('/acessos', [DocumentController::class, 'updatePermissions'])->name('permissions');
        Route::post('/', [DocumentController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [DocumentController::class, 'edit'])->name('edit');
        Route::put('/{id}', [DocumentController::class, 'update'])->name('update');
        Route::delete('/{id}', [DocumentController::class, 'destroy'])->name('destroy');
    });

    // Feriados para os calendários (visível a todos os utilizadores com acesso à dashboard)
    Route::get('backoffice/rh/feriados/eventos', [HrHolidayController::class, 'events'])->name('backoffice.hr.holidays.events');

    //Recursos Humanos
    // Recursos Humanos: gestão de RH vê e gere tudo; os restantes só veem a sua parte (App\Services\HrAccess)
    Route::prefix('backoffice/rh')->name('backoffice.hr.')->middleware('hr.access')->group(function () {
        // Consulta (cada um vê a sua parte; a filtragem é feita nos controladores)
        Route::get('/hotline', [HrController::class, 'hotlineSchedule'])->name('hotline.index');
        Route::get('/piquete', [HrController::class, 'piqueteSchedule'])->name('piquete.index');
        Route::get('/horario', [HrController::class, 'teamCalendar'])->name('team.index');
        Route::get('/calendario/eventos', [HrController::class, 'calendarEvents'])->name('calendar.events');
        Route::get('/ferias', [HrVacationController::class, 'index'])->name('vacations.index');
        Route::get('/faltas/eventos', [HrAbsenceController::class, 'events'])->name('absences.events');
        Route::get('/faltas/{id}/comprovativo', [HrAbsenceController::class, 'document'])->name('absences.document');
        Route::get('/feriados', [HrHolidayController::class, 'index'])->name('holidays.index');
        Route::get('/banco-horas', [HrTimeBankController::class, 'index'])->name('timebank.index');
        Route::post('/banco-horas', [HrTimeBankController::class, 'store'])->name('timebank.store');
        Route::post('/banco-horas/{id}/anexos', [HrTimeBankController::class, 'attach'])->name('timebank.files.store');
        Route::get('/banco-horas/anexo/{file}', [HrTimeBankController::class, 'showFile'])->name('timebank.files.show');
        Route::delete('/banco-horas/anexo/{file}', [HrTimeBankController::class, 'deleteFile'])->name('timebank.files.delete');

        // Despesas: cada um lanca as suas e anexa comprovativos; so a direcao decide (ver controlador)
        Route::get('/despesas', [HrExpenseController::class, 'index'])->name('expenses.index');
        Route::get('/despesas/exportar', [HrExpenseController::class, 'export'])->name('expenses.export');
        Route::post('/despesas', [HrExpenseController::class, 'store'])->name('expenses.store');
        Route::put('/despesas/{id}', [HrExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('/despesas/{id}', [HrExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::post('/despesas/{id}/anexos', [HrExpenseController::class, 'attach'])->name('expenses.files.store');
        Route::get('/despesas/anexo/{file}', [HrExpenseController::class, 'showFile'])->name('expenses.files.show');
        Route::delete('/despesas/anexo/{file}', [HrExpenseController::class, 'deleteFile'])->name('expenses.files.delete');
        Route::post('/despesas/{id}/aprovar', [HrExpenseController::class, 'approve'])->name('expenses.approve');
        Route::post('/despesas/{id}/rejeitar', [HrExpenseController::class, 'reject'])->name('expenses.reject');
        Route::post('/despesas/{id}/pagar', [HrExpenseController::class, 'pay'])->name('expenses.pay');
        Route::post('/despesas/{id}/despagar', [HrExpenseController::class, 'unpay'])->name('expenses.unpay');

        // Colaboradores: o controlador limita ao Coordenador, ao Country Manager e à Administrativa
        Route::get('/colaboradores', [HrController::class, 'staffIndex'])->name('staff.index');
        Route::get('/colaboradores/create', [HrController::class, 'staffCreate'])->name('staff.create');
        Route::post('/colaboradores', [HrController::class, 'staffStore'])->name('staff.store');
        Route::get('/colaboradores/{id}/edit', [HrController::class, 'staffEdit'])->name('staff.edit');
        Route::put('/colaboradores/{id}', [HrController::class, 'staffUpdate'])->name('staff.update');
        Route::delete('/colaboradores/{id}', [HrController::class, 'staffDelete'])->name('staff.delete');

        // Alterações: só gestão de RH
        Route::middleware('hr.access:manager')->group(function () {
            Route::get('/hotline/substituicao', [HrController::class, 'overrideCreate'])->name('hotline.override.create');
            Route::post('/hotline/substituicao', [HrController::class, 'overrideStore'])->name('hotline.override.store');
            Route::delete('/hotline/substituicao/{id}', [HrController::class, 'overrideDelete'])->name('hotline.override.delete');

            Route::post('/ferias', [HrVacationController::class, 'store'])->name('vacations.store');
            Route::post('/ferias/{id}/aprovar', [HrVacationController::class, 'approve'])->name('vacations.approve');
            Route::post('/ferias/{id}/rejeitar', [HrVacationController::class, 'reject'])->name('vacations.reject');
            Route::delete('/ferias/{id}', [HrVacationController::class, 'destroy'])->name('vacations.destroy');
            Route::put('/ferias/saldo/{staff}', [HrVacationController::class, 'updateBalance'])->name('vacations.balance');

            Route::post('/faltas', [HrAbsenceController::class, 'store'])->name('absences.store');
            Route::get('/faltas/{id}/edit', [HrAbsenceController::class, 'edit'])->name('absences.edit');
            Route::put('/faltas/{id}', [HrAbsenceController::class, 'update'])->name('absences.update');
            Route::post('/faltas/{id}/decidir', [HrAbsenceController::class, 'decide'])->name('absences.decide');
            Route::delete('/faltas/{id}', [HrAbsenceController::class, 'destroy'])->name('absences.destroy');
            Route::delete('/faltas/{id}/comprovativo', [HrAbsenceController::class, 'deleteDocument'])->name('absences.document.delete');

            Route::post('/banco-horas/{id}/decidir', [HrTimeBankController::class, 'decide'])->name('timebank.decide');
            Route::delete('/banco-horas/{id}', [HrTimeBankController::class, 'destroy'])->name('timebank.destroy');
            Route::put('/banco-horas/{id}', [HrTimeBankController::class, 'update'])->name('timebank.update');
            Route::post('/banco-horas/piquetes/confirmar', [HrTimeBankController::class, 'confirmPiquete'])->name('timebank.piquetes.confirm');
            Route::get('/banco-horas/exportar', [HrTimeBankController::class, 'export'])->name('timebank.export');

            Route::post('/feriados', [HrHolidayController::class, 'store'])->name('holidays.store');
            Route::delete('/feriados/{id}', [HrHolidayController::class, 'destroy'])->name('holidays.destroy');
        });
    });

    // Quadro: tarefas dadas a pessoas, com respostas. Nada a ver com as tarefas recorrentes.
    Route::prefix('backoffice/quadro')->name('backoffice.board.')->group(function () {
        Route::get('/', [BoardTaskController::class, 'index'])->name('index');
        Route::post('/', [BoardTaskController::class, 'store'])->name('store');
        Route::put('/{id}', [BoardTaskController::class, 'update'])->name('update');
        Route::post('/{id}/mover', [BoardTaskController::class, 'move'])->name('move');
        Route::post('/{id}/passar', [BoardTaskController::class, 'reassign'])->name('reassign');
        Route::post('/{id}/responder', [BoardTaskController::class, 'comment'])->name('comment');
        Route::delete('/{id}', [BoardTaskController::class, 'destroy'])->name('destroy');
    });

    // Checklist diaria da Hotline: a lista e da chefia, a validacao e de quem esta de servico
    Route::prefix('backoffice/checklist')->name('backoffice.checklist.')->group(function () {
        Route::get('/', [HotlineChecklistController::class, 'index'])->name('index');
        Route::post('/', [HotlineChecklistController::class, 'store'])->name('store');
        Route::put('/{id}', [HotlineChecklistController::class, 'update'])->name('update');
        Route::post('/{id}/ordem', [HotlineChecklistController::class, 'ordem'])->name('ordem');
        Route::post('/{id}/validar', [HotlineChecklistController::class, 'validar'])->name('validar');
        Route::post('/{id}/desfazer', [HotlineChecklistController::class, 'desfazer'])->name('desfazer');
        Route::delete('/{id}', [HotlineChecklistController::class, 'destroy'])->name('destroy');
    });

    // Entregas a Tecnicos: registo proprio de pecas e ferramentas, independente do stock
    Route::prefix('backoffice/entregas')->name('backoffice.deliveries.')->group(function () {
        Route::get('/', [ToolDeliveryController::class, 'index'])->name('index');
        Route::post('/', [ToolDeliveryController::class, 'store'])->name('store');
        Route::get('/exportar', [ToolDeliveryController::class, 'export'])->name('export');
        Route::post('/proalpha', [ToolDeliveryController::class, 'proalphaBulk'])->name('proalpha.bulk');
        Route::put('/{id}', [ToolDeliveryController::class, 'update'])->name('update');
        Route::post('/{id}/proalpha', [ToolDeliveryController::class, 'proalpha'])->name('proalpha');
        Route::delete('/{id}', [ToolDeliveryController::class, 'destroy'])->name('destroy');
    });

    // Catálogo de Peças: consultar código, nome, descrição e fotografia (técnicos incluídos, só leitura)
    Route::get('/backoffice/pecas', [PartCatalogController::class, 'index'])->name('backoffice.parts.index');
    Route::post('/backoffice/pecas/modelo', [PartCatalogController::class, 'marcarModelo'])->name('backoffice.parts.modelo');
    Route::get('/backoffice/pecas/modelos-nas-observacoes', [PartCatalogController::class, 'sugestoes'])->name('backoffice.parts.sugestoes');
    Route::post('/backoffice/pecas/modelos-nas-observacoes', [PartCatalogController::class, 'aplicarSugestoes'])->name('backoffice.parts.sugestoes.aplicar');

    Route::prefix('backoffice/stock')->name('backoffice.stock.')->group(function () {
        Route::redirect('/', '/backoffice/stock/items')->name('index');
        Route::get('/items', [StockController::class, 'index'])->name('items.index');
        Route::get('/importar', [StockImportController::class, 'index'])->name('import.index');
        Route::get('/importar/modelo', [StockImportController::class, 'template'])->name('import.template');
        Route::post('/importar/prever', [StockImportController::class, 'preview'])->name('import.preview');
        Route::post('/importar/aplicar', [StockImportController::class, 'apply'])->name('import.apply');
        Route::post('/importar/cancelar', [StockImportController::class, 'cancel'])->name('import.cancel');
        // Alertas de stock (peças gastas que o técnico não tinha na carrinha): só o coordenador
        Route::get('/alertas', [\App\Http\Controllers\AlertaStockController::class, 'index'])->name('alertas.index');
        Route::post('/alertas/vistos', [\App\Http\Controllers\AlertaStockController::class, 'vistos'])->name('alertas.vistos');
        Route::post('/alertas/{alerta}/visto', [\App\Http\Controllers\AlertaStockController::class, 'visto'])->name('alertas.visto');
        // Ficheiros de stock da Alemanha (Lagerbestand): cada um deixa o armazém ou a carrinha de um técnico igual ao ficheiro
        Route::post('/importar/lagerbestand', [StockImportController::class, 'lagerPrever'])->name('import.lager.preview');
        Route::post('/importar/lagerbestand/destinos', [StockImportController::class, 'lagerDestinos'])->name('import.lager.destinos');
        Route::post('/importar/lagerbestand/aplicar', [StockImportController::class, 'lagerAplicar'])->name('import.lager.apply');
        Route::post('/importar/lagerbestand/cancelar', [StockImportController::class, 'lagerCancelar'])->name('import.lager.cancel');
        Route::get('/items/create', [StockController::class, 'create'])->name('items.create');
        Route::post('/items', [StockController::class, 'store'])->name('items.store');
        Route::get('/items/{item}/edit', [StockController::class, 'edit'])->name('items.edit');
        Route::put('/items/{item}', [StockController::class, 'update'])->name('items.update');
        Route::delete('/items/{item}', [StockController::class, 'destroyItem'])->name('items.destroy');
        Route::get('/items/{item}/imagem', [StockController::class, 'itemImage'])->name('items.image');
        Route::get('/items/{item}/imagem/miniatura', [StockController::class, 'itemImageThumb'])->name('items.image.thumb');

        Route::get('/movements', [StockController::class, 'movements'])->name('movements.index');
        Route::delete('/movements/{movement}', [StockController::class, 'destroyMovement'])->name('movements.destroy');
        Route::get('/technicians', [StockController::class, 'technicians'])->name('technicians.index');
        Route::get('/export/items', [StockController::class, 'exportItems'])->name('export.items');
        Route::get('/export/movements', [StockController::class, 'exportMovements'])->name('export.movements');
        Route::get('/export/technicians', [StockController::class, 'exportTechnicians'])->name('export.technicians');
        Route::get('/export/technicians/{technician}', [StockController::class, 'exportTechnician'])->name('export.technician');

        Route::post('/warehouse-in', [StockController::class, 'warehouseIn'])->name('warehouse_in');
        Route::post('/transfer', [StockController::class, 'transfer'])->name('transfer');
        Route::post('/return', [StockController::class, 'returnFromTechnician'])->name('return');
        Route::post('/consume', [StockController::class, 'consume'])->name('consume');
        Route::post('/adjust', [StockController::class, 'adjust'])->name('adjust');
    });


    // Technical Requests
    Route::prefix('backoffice/technical-requests')->group(function () {
        Route::get('/', [TechnicalRequestController::class, 'index'])->name('backoffice.technical_requests.index');
        Route::get('/open/all', [TechnicalRequestController::class, 'openAllRequests'])->name('backoffice.technical_requests.open_all');
        Route::get('/closed/all', [TechnicalRequestController::class, 'closedRequests'])->name('backoffice.technical_requests.closed_all');
        Route::get('/technicians', [TechnicalRequestController::class, 'technicians'])->name('backoffice.technical_requests.technicians');
        // Quadro da semana: tecnicos em linhas, dias em colunas
        Route::get('/semana', [TechnicalRequestController::class, 'week'])->name('backoffice.technical_requests.week');
        Route::get('/minha-semana', [TechnicalRequestController::class, 'myWeek'])->name('backoffice.technical_requests.my_week');
        Route::post('/{id}/agendar', [TechnicalRequestController::class, 'schedule'])->name('backoffice.technical_requests.schedule');
        Route::get('/technicians/open/all', [TechnicalRequestController::class, 'openAllTechnicians'])->name('backoffice.technical_requests.open_all_technicians');
        Route::get('/technicians/{id}/open', [TechnicalRequestController::class, 'openByTechnician'])->name('backoffice.technical_requests.open_by_technician');
        Route::get('/technicians/{id}/status/{estado}', [TechnicalRequestController::class, 'byTechnicianStatus'])->name('backoffice.technical_requests.by_technician_status');
        Route::get('/my-open', [TechnicalRequestController::class, 'myOpenRequests'])->name('backoffice.technical_requests.my_open');
        Route::get('/create', [TechnicalRequestController::class, 'create'])->name('backoffice.technical_requests.create');
        Route::post('/store', [TechnicalRequestController::class, 'store'])->name('backoffice.technical_requests.store');
        Route::get('/{id}/show', [TechnicalRequestController::class, 'show'])->name('backoffice.technical_requests.show');
        Route::get('/{id}/edit', [TechnicalRequestController::class, 'edit'])->name('backoffice.technical_requests.edit');
        Route::put('/{id}', [TechnicalRequestController::class, 'update'])->name('backoffice.technical_requests.update');
        Route::patch('/{id}/assign-technician', [TechnicalRequestController::class, 'assignTechnician'])->name('backoffice.technical_requests.assign_technician');
        Route::delete('/files/{file}', [TechnicalRequestController::class, 'deleteFile'])->name('backoffice.technical_requests.files.delete');
        Route::get('/{id}/delete', [TechnicalRequestController::class, 'delete'])->name('backoffice.technical_requests.delete');

        // 🔹 Nova rota de exportação para Excel
        Route::get('/export', [TechnicalRequestController::class, 'export'])->name('backoffice.technical_requests.export');
        Route::get('/export/technician/{id}', [TechnicalRequestController::class, 'exportByTechnician'])->name('backoffice.technical_requests.export_by_technician');
    });


    //States
    Route::prefix('state')->group(function () {
        Route::get('/', [StateController::class, 'index'])->name('backoffice.state.index');
        Route::get('/create', [StateController::class, 'create'])->name('backoffice.state.create');
        Route::post('/store', [StateController::class, 'store'])->name('backoffice.state.store');
        Route::get('/{id}', [StateController::class, 'show'])->name('backoffice.state.show');
        Route::get('/{id}/edit', [StateController::class, 'edit'])->name('backoffice.state.edit');
        Route::get('/{id}/delete', [StateController::class, 'delete'])->name('backoffice.state.delete');
        Route::post('{id}/update', [StateController::class, 'update'])->name('backoffice.state.update')->middleware(['auth']);
    });

    //Contacts
    Route::prefix('contacts')->group(function () {
        Route::get('/', [ContactController::class, 'index'])->name('backoffice.contacts.index');
        Route::get('/create', [ContactController::class, 'create'])->name('backoffice.contacts.create');
        Route::post('/store', [ContactController::class, 'store'])->name('backoffice.contacts.store');
        Route::get('/{id}', [ContactController::class, 'show'])->name('backoffice.contacts.show');
        Route::get('/{id}/edit', [ContactController::class, 'edit'])->name('backoffice.contacts.edit');
        Route::get('/{id}/delete', [ContactController::class, 'delete'])->name('backoffice.contacts.delete');
        Route::post('{id}/update', [ContactController::class, 'update'])->name('backoffice.contacts.update')->middleware(['auth']);
    });

    //Clients
    Route::prefix('clients')->group(function () {
        Route::get('/', [ClientController::class, 'index'])->name('backoffice.clients.index');
        Route::get('/create', [ClientController::class, 'create'])->name('backoffice.clients.create');
        Route::post('/store', [ClientController::class, 'store'])->name('backoffice.clients.store');
        Route::get('/{id}', [ClientController::class, 'show'])->name('backoffice.clients.show');
        Route::get('/{id}/edit', [ClientController::class, 'edit'])->name('backoffice.clients.edit');
        Route::get('/{id}/delete', [ClientController::class, 'delete'])->name('backoffice.clients.delete');
        Route::post('{id}/update', [ClientController::class, 'update'])->name('backoffice.clients.update')->middleware(['auth']);
    });

    //Leads
    Route::prefix('leads')->group(function () {
        Route::get('/', [LeadController::class, 'index'])->name('backoffice.leads.index');
        Route::get('/create', [LeadController::class, 'create'])->name('backoffice.leads.create');
        Route::post('/store', [LeadController::class, 'store'])->name('backoffice.leads.store');
        Route::get('/{id}', [LeadController::class, 'show'])->name('backoffice.leads.show');
        Route::get('/{id}/edit', [LeadController::class, 'edit'])->name('backoffice.leads.edit');
        Route::get('/{id}/delete', [LeadController::class, 'delete'])->name('backoffice.leads.delete');
        Route::post('{id}/update', [LeadController::class, 'update'])->name('backoffice.leads.update')->middleware(['auth']);
    });

    //Response Text for email
    Route::prefix('returnText')->group(function () {
        Route::get('/', [ReturnTextController::class, 'index'])->name('backoffice.returnText.index');
        Route::post('/store', [ReturnTextController::class, 'store'])->name('backoffice.returnText.store');
    });




    Route::get('leadhistory/{id}', [LeadHistoryController::class, 'show'])->name('backoffice.leadHistory.show');



    //Admin
    Route::get('/backoffice/loginactivity', [LoginActivityController::class, 'index'])->name('backoffice.loginactivity.index')->middleware(['hasPermission:view_loginactivity']);
    Route::post('/backoffice/loginactivity/ip-nome', [LoginActivityController::class, 'nomearIp'])->name('backoffice.loginactivity.ip_nome')->middleware(['hasPermission:view_loginactivity']);

    Route::get('/backoffice/users', [UsersController::class, 'index'])->name('backoffice.users.index')->middleware(['hasPermission:view_users']);
    Route::get('/dashboard/users/create', [UsersController::class, 'create'])->name('dashboard.users.create')->middleware(['hasPermission:manage_users']);
    Route::get('/dashboard/users/create/store', [UsersController::class, 'store'])->name('dashboard.users.store')->middleware(['hasPermission:manage_users']);
    Route::get('/dashboard/users/show/{user}', [UsersController::class, 'show'])->name('dashboard.users.show')->middleware(['hasPermission:manage_users']);
    Route::get('/backoffice/dashboard/users/edit/{user}', [UsersController::class, 'edit'])->name('dashboard.users.edit')->middleware(['hasPermission:manage_users']);
    Route::put('/dashboard/users/edit/{user}/update', [UsersController::class, 'update'])->name('dashboard.users.update')->middleware(['hasPermission:manage_users']);
    Route::get('/dashboard/users/delete/{user}', [UsersController::class, 'delete'])->name('dashboard.users.delete')->middleware(['hasPermission:manage_users']);
    Route::get('/backoffice/dashboard/users/destroy/{user}', [UsersController::class, 'destroy'])->name('dashboard.users.destroy')->middleware(['hasPermission:manage_users']);
    Route::put('/backoffice/dashboard/users/{user}/locale', [UsersController::class, 'locale'])->name('user.locale')->middleware(['auth']);
    Route::put('/backoffice/dashboard/users/{user}/password', [ProfileController::class, 'changePassword'])->name('user.password');
    Route::get('/dashboard/users/pass/{user}', [UsersController::class, 'pass'])->name('dashboard.users.pass')->middleware(['hasPermission:manage_users']);
    Route::post('/dashboard/users/pass/store', [UsersController::class, 'passstore'])->name('dashboard.users.passstore')->middleware(['hasPermission:manage_users']);

    Route::get('/backoffice/roles', [RolesController::class, 'index'])->name('backoffice.roles.index')->middleware(['hasPermission:manage_roles']);
    Route::get('/backoffice/roles/create', [RolesController::class, 'create'])->name('backoffice.roles.create')->middleware(['hasPermission:manage_roles']);
    Route::post('/backoffice/roles/create/store', [RolesController::class, 'store'])->name('backoffice.roles.store')->middleware(['hasPermission:manage_roles']);
    Route::get('/backoffice/roles/edit/{role}', [RolesController::class, 'edit'])->name('backoffice.roles.edit')->middleware(['hasPermission:manage_roles']);
    Route::post('/backoffice/roles/edit/{role}/update', [RolesController::class, 'update'])->name('backoffice.roles.update')->middleware(['hasPermission:manage_roles']);
    Route::get('/backoffice/roles/delete/{role}', [RolesController::class, 'delete'])->name('backoffice.roles.delete')->middleware(['hasPermission:manage_roles']);

    Route::get('/backoffice/permissions', [PermissionsController::class, 'index'])->name('backoffice.permissions.index')->middleware(['hasPermission:view_permissions']);
    Route::get('/backoffice/permissions/create', [PermissionsController::class, 'create'])->name('backoffice.permissions.create')->middleware(['hasPermission:view_permissions']);
    Route::post('/backoffice/permissions/create/store', [PermissionsController::class, 'store'])->name('backoffice.permissions.store')->middleware(['hasPermission:view_permissions']);
    Route::get('/backoffice/permissions/edit/{role}', [PermissionsController::class, 'edit'])->name('backoffice.permissions.edit')->middleware(['hasPermission:view_permissions']);
    Route::post('/backoffice/permissions/edit/{role}/update', [PermissionsController::class, 'update'])->name('backoffice.permissions.update')->middleware(['hasPermission:view_permissions']);
    Route::get('/backoffice/permissions/delete/{role}', [PermissionsController::class, 'delete'])->name('backoffice.permissions.delete')->middleware(['hasPermission:view_permissions']);

    Route::get('/backoffice/profile', [ProfileController::class, 'index'])->name('backoffice.profile.index');
    Route::get('/backoffice/myprofile', [ProfileController::class, 'myprofile'])->name('backoffice.myprofile.index');
    Route::get('/backoffice/change-password', [ProfileController::class, 'changePasswordForm'])->name('backoffice.profile.change-password');
    Route::post('/backoffice/profile/change-password/save', [ProfileController::class, 'changePassword'])->name('backoffice.profile.change-password.save');

    Route::get('/backoffice/configurations', [ConfigurationsController::class, 'index'])->name('backoffice.configurations.index')->middleware(['hasPermission:view_configurations']);
    Route::post('/backoffice/configurations/store', [ConfigurationsController::class, 'store'])->name('backoffice.configurations.store')->middleware(['hasPermission:manage_configurations']);

    Route::put('/backoffice/dashboard/users/{user}/locale', [UsersController::class, 'locale'])->middleware('auth')->name('user.locale');
});
