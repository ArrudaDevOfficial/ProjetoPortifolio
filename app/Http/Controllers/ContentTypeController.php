<?php

namespace App\Http\Controllers;

use App\Models\ContentType;
use Illuminate\Http\Request;

class ContentTypeController extends Controller
{
    public function index()
    {
        $contentTypes = ContentType::orderBy('name')->get();
        return view('productivity.estimates', compact('contentTypes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'             => 'required|string|max:100|unique:content_types,name',
            'estimated_hours'  => 'required|numeric|min:0.5|max:200',
        ]);

        ContentType::create([
            'name'            => $request->name,
            'estimated_hours' => $request->estimated_hours,
            'is_active'       => true,
        ]);

        return redirect()->route('admin.content-types.index')
            ->with('success', 'Tipo de atividade criado com sucesso.');
    }

    public function update(Request $request, ContentType $contentType)
    {
        $request->validate([
            'name'             => 'required|string|max:100|unique:content_types,name,' . $contentType->id,
            'estimated_hours'  => 'required|numeric|min:0.5|max:200',
            'is_active'        => 'boolean',
        ]);

        $contentType->update([
            'name'            => $request->name,
            'estimated_hours' => $request->estimated_hours,
            'is_active'       => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.content-types.index')
            ->with('success', 'Tipo de atividade atualizado com sucesso.');
    }

    public function destroy(ContentType $contentType)
    {
        if ($contentType->tasks()->exists()) {
            return redirect()->route('admin.content-types.index')
                ->with('error', 'Não é possível remover: existem tarefas usando este tipo. Desative-o em vez de remover.');
        }

        $contentType->delete();

        return redirect()->route('admin.content-types.index')
            ->with('success', 'Tipo de atividade removido.');
    }
}