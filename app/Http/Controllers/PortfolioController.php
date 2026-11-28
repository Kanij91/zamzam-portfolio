<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\PortfolioContent;
use Illuminate\Contracts\View\View;

final class PortfolioController extends Controller
{
    public function __invoke(PortfolioContent $content): View
    {
        return view('portfolio.index', [
            'portfolio' => $content->load(),
        ]);
    }
}
