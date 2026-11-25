<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\State;


class StateController extends Controller
{
    
    /**
     * Get all states.
     */
    public function index()
    {
        try {
            $states = State::all();

            return _successful(
                $states,
                'States retrieved successfully'
            );

        } catch (\Throwable $e) {

            return _failed(
                'Unable to retrieve states',
                500
            );
        }
    }

    /**
     * Get universities belonging to a state.
     */
    public function universities($state_id)
    {
        try {
            $state = State::find($state_id);

            if (!$state) {
                return _failed(
                    'State not found',
                    404
                );
            }

            $universities = $state->universities;

            return _successful(
                $universities,
                'Universities retrieved successfully'
            );

        } catch (\Throwable $e) {

            return _failed(
                'Unable to retrieve universities',
                500
            );
        }
    }
}
