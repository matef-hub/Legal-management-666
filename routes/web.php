<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\language\LanguageController;
use App\Http\Controllers\pages\HomePage;
use App\Http\Controllers\pages\Page2;
use App\Http\Controllers\CompanyDocumentController;
use App\Http\Controllers\RentalContractController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\pages\MiscError;
use App\Http\Controllers\authentications\LoginBasic;
use App\Http\Controllers\authentications\RegisterBasic;

// Main Page Route

Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified'])->group(function () {
    Route::get('/', [HomePage::class, 'index'])->name('pages-home');
    Route::get('/expiring-toast', [HomePage::class, 'expiringToast']);
    // القراءة متاحة لكل من سجّل الدخول (viewer / editor / admin)
    Route::get('company_documents', [CompanyDocumentController::class, 'index'])->name('company_documents.index');
    Route::get('company_documents/{company_document}', [CompanyDocumentController::class, 'show'])->name('company_documents.show');
    Route::get('/company-documents-list', [CompanyDocumentController::class, 'list']);
    Route::get('/export-documents/pdf', [CompanyDocumentController::class, 'exportPdf']);
    Route::get('/export-documents/docx', [CompanyDocumentController::class, 'exportDocx']);

    Route::get('rental_contracts', [RentalContractController::class, 'index'])->name('rental_contracts.index');
    Route::get('rental_contracts/{rental_contract}', [RentalContractController::class, 'show'])->name('rental_contracts.show');
    Route::get('/rental-contracts-list', [RentalContractController::class, 'list'])->name('rental-contracts.list');
    Route::get('/export-contracts/pdf', [RentalContractController::class, 'exportPdf'])->name('rental-contracts.export.pdf');
    Route::get('/export-contracts/docx', [RentalContractController::class, 'exportDocx'])->name('rental-contracts.export.docx');

    // الإضافة والتعديل: admin و editor فقط
    Route::middleware('role:admin,editor')->group(function () {
        Route::post('company_documents', [CompanyDocumentController::class, 'store'])->name('company_documents.store');
        Route::put('company_documents/{company_document}', [CompanyDocumentController::class, 'update'])->name('company_documents.update');
        Route::patch('company_documents/{company_document}', [CompanyDocumentController::class, 'update']);

        Route::post('rental_contracts', [RentalContractController::class, 'store'])->name('rental_contracts.store');
        Route::put('rental_contracts/{rental_contract}', [RentalContractController::class, 'update'])->name('rental_contracts.update');
        Route::patch('rental_contracts/{rental_contract}', [RentalContractController::class, 'update']);
    });

    // الحذف: admin فقط
    Route::middleware('role:admin')->group(function () {
        Route::delete('company_documents/{company_document}', [CompanyDocumentController::class, 'destroy'])->name('company_documents.destroy');
        Route::delete('rental_contracts/{rental_contract}', [RentalContractController::class, 'destroy'])->name('rental_contracts.destroy');

        // إدارة المستخدمين والصلاحيات
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}/role', [UserController::class, 'updateRole'])->name('users.role');
    });

    // تحميل المرفقات من القرص الخاص (لمن سجّل الدخول فقط)
    Route::get('/attachments/{type}/{id}', [AttachmentController::class, 'download'])->name('attachments.download');
});
