<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class EmployeeController extends Controller
{
    public function index()
    {
        $employees = Employee::orderBy('name')->paginate(10);
        return view('employees.index', compact('employees'));
    }

    public function create()
    {
        return view('employees.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:employees',
            'password' => 'required|string|min:8|confirmed',
            'role'     => 'required|in:admin,manager,designer,copywriter,editor',
            'is_active'=> 'boolean',
        ]);

        Employee::create([
            'name'      => $request->name,
            'email'     => $request->email,
            'password'  => Hash::make($request->password),
            'role'      => $request->role,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.employees.index')
            ->with('success', 'Funcionário cadastrado com sucesso.');
    }

    public function show(Employee $employee)
    {
        $employee->load('tasks', 'projectAssignments.project');
        return view('employees.show', compact('employee'));
    }

    public function edit(Employee $employee)
    {
        return view('employees.edit', compact('employee'));
    }

    public function update(Request $request, Employee $employee)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:employees,email,' . $employee->id,
            'password' => 'nullable|string|min:8|confirmed',
            'role'     => 'required|in:admin,manager,designer,copywriter,editor',
            'is_active'=> 'boolean',
        ]);

        $data = [
            'name'      => $request->name,
            'email'     => $request->email,
            'role'      => $request->role,
            'is_active' => $request->boolean('is_active'),
        ];

        // Só atualiza a senha se uma nova foi informada
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $employee->update($data);

        return redirect()->route('admin.employees.index')
            ->with('success', 'Funcionário atualizado com sucesso.');
    }

    public function destroy(Employee $employee)
    {
        // Impede que o admin delete a si mesmo
        if ($employee->id === auth()->id()) {
            return redirect()->route('admin.employees.index')
                ->with('error', 'Você não pode remover sua própria conta.');
        }

        $employee->delete();

        return redirect()->route('admin.employees.index')
            ->with('success', 'Funcionário removido com sucesso.');
    }
}