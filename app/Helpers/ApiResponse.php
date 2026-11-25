<?php

if (!function_exists('_successful')) {
    function _successful($data = null, $message = 'Request Successful', $status = 200)
    {
        return response()->json([
            'status'  => 'Successful',
            'message' => $message,
            'data'    => $data
        ], $status);
    }
}

if (!function_exists('_failed')) {
    function _failed($message = 'Request Failed', $status = 400, $data = null)
    {
        return response()->json([
            'status'  => 'Failed',
            'message' => $message,
            'data'    => $data
        ], $status);
    }
}