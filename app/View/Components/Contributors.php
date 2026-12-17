<?php

namespace App\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Http;
use Illuminate\View\Component;

class Contributors extends Component
{
    /**
     * Get the view / contents that represent the component.
     *
     * @return View|\Closure|string
     */
    public function render()
    {
        $contributors = Http::when(config('services.github.token'), fn ($request, $token) => $request->withBasicAuth('token', $token))
            ->get('https://api.github.com/repos/orchidsoftware/platform/contributors', [
                'per_page' => 70,
            ])
            ->json();

        return view('components.contributors', [
            'contributors' => $contributors,
        ]);
    }
}
