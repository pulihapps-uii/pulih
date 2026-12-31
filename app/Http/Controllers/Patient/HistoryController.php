<?php

declare(strict_types=1);

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Concerns\ReadsSearchTerm;
use App\Http\Controllers\Concerns\RendersPage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HistoryController
{
    use ReadsSearchTerm, RendersPage;

    public function index(Request $request): View|JsonResponse
    {
        $patient = $request->user('patient');
        $search = $this->searchTerm($request);
        $histories = $patient->controlSchedules()->history()->search($search)->get();

        return $this->page('patient.history.index', compact('patient', 'histories', 'search'));
    }
}
