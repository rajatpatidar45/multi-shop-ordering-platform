<?php

namespace App\Http\Controllers;

use App\Models\ValidationMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ValidationMessageController extends Controller
{
    public function index(): View
    {
        $validations = ValidationMessage::query()
            ->orderBy('field')
            ->orderBy('rule')
            ->paginate(20);

        return view('admin.validation-message.index', compact('validations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'field' => ['required', 'string', 'max:255'],
            'rule' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'original_message' => ['nullable', 'string', 'max:5000'],
            'pages' => ['nullable', 'string', 'max:255'],
        ]);

        $field = trim((string) $validated['field']);
        $rule = trim((string) $validated['rule']);
        $fieldRule = $field . '.' . $rule;

        validator(
            ['field_rule' => $fieldRule],
            ['field_rule' => ['required', Rule::unique('validation_messages', 'field_rule')]],
            ['field_rule.unique' => 'This field and rule combination already exists.']
        )->validate();

        ValidationMessage::query()->create([
            'field' => $field,
            'rule' => $rule,
            'field_rule' => $fieldRule,
            'message' => trim((string) $validated['message']),
            'original_message' => trim((string) ($validated['original_message'] ?? '')) ?: null,
            'pages' => trim((string) ($validated['pages'] ?? '')) ?: null,
        ]);

        return redirect()
            ->route('validation-message.index')
            ->with('success', 'Validation message created successfully.');
    }

    public function update(Request $request, ValidationMessage $validationMessage): RedirectResponse
    {
        $validated = $request->validate([
            'field' => ['required', 'string', 'max:255'],
            'rule' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'original_message' => ['nullable', 'string', 'max:5000'],
            'pages' => ['nullable', 'string', 'max:255'],
        ]);

        $field = trim((string) $validated['field']);
        $rule = trim((string) $validated['rule']);
        $fieldRule = $field . '.' . $rule;

        validator(
            ['field_rule' => $fieldRule],
            ['field_rule' => ['required', Rule::unique('validation_messages', 'field_rule')->ignore($validationMessage->id)]],
            ['field_rule.unique' => 'This field and rule combination already exists.']
        )->validate();

        $validationMessage->update([
            'field' => $field,
            'rule' => $rule,
            'field_rule' => $fieldRule,
            'message' => trim((string) $validated['message']),
            'original_message' => trim((string) ($validated['original_message'] ?? '')) ?: null,
            'pages' => trim((string) ($validated['pages'] ?? '')) ?: null,
        ]);

        return redirect()
            ->route('validation-message.index')
            ->with('success', 'Validation message updated successfully.');
    }

    public function destroy(ValidationMessage $validationMessage): RedirectResponse
    {
        $validationMessage->delete();

        return redirect()
            ->route('validation-message.index')
            ->with('success', 'Validation message deleted successfully.');
    }
}

