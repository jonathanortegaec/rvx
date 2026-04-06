<?php

Route::post('/import',                   [ExcelImportController::class, 'import']);
Route::get('/import/{importId}/status',  [ExcelImportController::class, 'importStatus']);
Route::post('/upload-csv',               [ExcelImportController::class, 'uploadCsv']);
Route::post('/get-columns',              [ExcelImportController::class, 'getColumns']);