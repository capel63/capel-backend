<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminError;
use App\Services\Admin\GoogleDrive;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class GoogleDriveCallbackController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        try {
            $toast = ['success', __(GoogleDrive::complete($request->user('admin'), $request->query()))];
        } catch (AdminError $e) {
            $toast = ['error', __($e->getMessage())];
        } catch (Throwable $e) {
            report($e);
            $toast = ['error', __('Google Drive authorization failed. Please reconnect and grant permission.')];
        }

        return redirect('/admin/settings/google-drive')->with('toast', $toast);
    }
}
