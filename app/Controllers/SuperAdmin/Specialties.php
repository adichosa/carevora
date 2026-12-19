<?php

namespace App\Controllers\SuperAdmin;

use App\Controllers\BaseController;
use App\Models\SpecialtyModel;

class Specialties extends BaseController
{
    public function index()
    {
        $model = new SpecialtyModel();
        $search = trim((string) $this->request->getGet('search'));
        if ($search !== '') {
            $model->groupStart()->like('specialty_name', $search)->orLike('specialty_code', $search)->groupEnd();
        }
        return view('superadmin/specialties/index', [
            'title' => 'Medical specialties',
            'specialties' => $model->orderBy('specialty_name', 'ASC')->paginate(10),
            'pager' => $model->pager,
            'search' => $search,
        ]);
    }

    public function new()
    {
        return view('superadmin/specialties/form', ['title' => 'Add specialty', 'specialty' => null]);
    }

    public function create()
    {
        $data = $this->readData();
        $errors = $this->validateSpecialtyData($data);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        (new SpecialtyModel())->insert($data);
        return redirect()->to('/superadmin/specialties')->with('success', 'Specialty created.');
    }

    public function edit(int $id)
    {
        $specialty = (new SpecialtyModel())->find($id);
        if (! $specialty) return redirect()->to('/superadmin/specialties')->with('error', 'Specialty not found.');
        return view('superadmin/specialties/form', ['title' => 'Edit specialty', 'specialty' => $specialty]);
    }

    public function update(int $id)
    {
        $model = new SpecialtyModel();
        if (! $model->find($id)) return redirect()->to('/superadmin/specialties')->with('error', 'Specialty not found.');
        $data = $this->readData();
        $errors = $this->validateSpecialtyData($data, $id);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $model->update($id, $data);
        return redirect()->to('/superadmin/specialties')->with('success', 'Specialty updated.');
    }

    public function toggle(int $id)
    {
        $model = new SpecialtyModel();
        $specialty = $model->find($id);
        if (! $specialty) return redirect()->to('/superadmin/specialties')->with('error', 'Specialty not found.');
        $model->update($id, ['status' => $specialty['status'] === 'active' ? 'inactive' : 'active']);
        return redirect()->to('/superadmin/specialties')->with('success', 'Specialty status updated.');
    }

    private function readData(): array
    {
        return [
            'specialty_name' => trim((string) $this->request->getPost('specialty_name')),
            'specialty_code' => strtoupper(trim((string) $this->request->getPost('specialty_code'))),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'status' => (string) $this->request->getPost('status'),
        ];
    }

    private function validateSpecialtyData(array $data, ?int $exceptId = null): array
    {
        $errors = [];
        if ($data['specialty_name'] === '' || strlen($data['specialty_name']) > 150) $errors[] = 'Name is required and must be 150 characters or fewer.';
        if ($data['specialty_code'] === '' || strlen($data['specialty_code']) > 50) $errors[] = 'Code is required and must be 50 characters or fewer.';
        if (! in_array($data['status'], ['active', 'inactive'], true)) $errors[] = 'Choose active or inactive status.';
        $query = db_connect()->table('specialties')->where('specialty_code', $data['specialty_code']);
        if ($exceptId !== null) $query->where('id !=', $exceptId);
        if ($query->countAllResults() > 0) $errors[] = 'That specialty code is already in use.';
        return $errors;
    }
}
