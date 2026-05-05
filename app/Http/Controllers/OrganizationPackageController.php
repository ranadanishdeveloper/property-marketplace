<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\OrganizationPackage;

class OrganizationPackageController extends Controller
{
    public function index()
    {
        return response()->json(OrganizationPackage::all());
    }
}
