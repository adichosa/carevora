<?php

namespace App\Controllers;

use App\Models\DiagnosticCategoryModel;
use App\Models\DiagnosticTestCatalogModel;

class DiagnosticCatalog extends BaseController
{
    public function index()
    {
        $search = trim((string) $this->request->getGet('search'));
        $categoryId = trim((string) $this->request->getGet('category'));
        $type = trim((string) $this->request->getGet('type'));
        $status = trim((string) $this->request->getGet('status'));
        $model = new DiagnosticTestCatalogModel();
        $model->select('diagnostic_test_catalog.*, diagnostic_categories.category_name')
            ->join('diagnostic_categories', 'diagnostic_categories.id = diagnostic_test_catalog.category_id', 'left');
        if ($search !== '') {
            $model->groupStart()->like('diagnostic_test_catalog.test_name', $search)
                ->orLike('diagnostic_test_catalog.test_code', $search)
                ->orLike('diagnostic_test_catalog.description', $search)
                ->orLike('diagnostic_test_catalog.specimen_type', $search)
                ->orLike('diagnostic_categories.category_name', $search)->groupEnd();
        }
        if (ctype_digit($categoryId) && (int) $categoryId > 0) $model->where('diagnostic_test_catalog.category_id', (int) $categoryId);
        if (in_array($type, ['laboratory', 'imaging', 'procedure', 'other'], true)) $model->where('diagnostic_test_catalog.test_type', $type);
        if (in_array($status, ['active', 'inactive'], true)) $model->where('diagnostic_test_catalog.status', $status);

        return view('diagnostic_catalog/index', [
            'title' => 'Diagnostic test catalog',
            'tests' => $model->orderBy('diagnostic_test_catalog.test_name')->paginate(20),
            'pager' => $model->pager,
            'categories' => $this->getCategories(true),
            'search' => $search,
            'categoryId' => $categoryId,
            'type' => $type,
            'status' => $status,
        ]);
    }

    public function newTest()
    {
        return view('diagnostic_catalog/test_form', ['title' => 'Add diagnostic test', 'test' => null, 'categories' => $this->getCategories()]);
    }

    public function createTest()
    {
        $data = $this->readTest();
        $errors = $this->validateTest($data);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        (new DiagnosticTestCatalogModel())->insert($data);
        return redirect()->to('/superadmin/diagnostic-catalog')->with('success', 'Diagnostic test added.');
    }

    public function editTest(int $id)
    {
        $test = (new DiagnosticTestCatalogModel())->find($id);
        if (! $test) return redirect()->to('/superadmin/diagnostic-catalog')->with('error', 'Diagnostic test not found.');
        return view('diagnostic_catalog/test_form', ['title' => 'Edit diagnostic test', 'test' => $test, 'categories' => $this->getCategories(true)]);
    }

    public function updateTest(int $id)
    {
        $model = new DiagnosticTestCatalogModel();
        if (! $model->find($id)) return redirect()->to('/superadmin/diagnostic-catalog')->with('error', 'Diagnostic test not found.');
        $data = $this->readTest();
        $errors = $this->validateTest($data, $id);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $model->update($id, $data);
        return redirect()->to('/superadmin/diagnostic-catalog')->with('success', 'Diagnostic test updated.');
    }

    public function toggleTest(int $id)
    {
        $model = new DiagnosticTestCatalogModel();
        $test = $model->find($id);
        if (! $test) return redirect()->to('/superadmin/diagnostic-catalog')->with('error', 'Diagnostic test not found.');
        $model->update($id, ['status' => $test['status'] === 'active' ? 'inactive' : 'active']);
        return redirect()->back()->with('success', 'Diagnostic test status updated.');
    }

    public function categories()
    {
        $search = trim((string) $this->request->getGet('search'));
        $model = new DiagnosticCategoryModel();
        if ($search !== '') $model->groupStart()->like('category_name', $search)->orLike('category_code', $search)->orLike('description', $search)->groupEnd();
        return view('diagnostic_catalog/categories', [
            'title' => 'Diagnostic categories',
            'categories' => $model->orderBy('category_name')->paginate(20),
            'pager' => $model->pager,
            'search' => $search,
        ]);
    }

    public function newCategory()
    {
        return view('diagnostic_catalog/category_form', ['title' => 'Add diagnostic category', 'category' => null]);
    }

    public function createCategory()
    {
        $data = $this->readCategory();
        $errors = $this->validateCategory($data);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        (new DiagnosticCategoryModel())->insert($data);
        return redirect()->to('/superadmin/diagnostic-catalog/categories')->with('success', 'Diagnostic category added.');
    }

    public function editCategory(int $id)
    {
        $category = (new DiagnosticCategoryModel())->find($id);
        if (! $category) return redirect()->to('/superadmin/diagnostic-catalog/categories')->with('error', 'Diagnostic category not found.');
        return view('diagnostic_catalog/category_form', ['title' => 'Edit diagnostic category', 'category' => $category]);
    }

    public function updateCategory(int $id)
    {
        $model = new DiagnosticCategoryModel();
        if (! $model->find($id)) return redirect()->to('/superadmin/diagnostic-catalog/categories')->with('error', 'Diagnostic category not found.');
        $data = $this->readCategory();
        $errors = $this->validateCategory($data, $id);
        if ($errors) return redirect()->back()->withInput()->with('errors', $errors);
        $model->update($id, $data);
        return redirect()->to('/superadmin/diagnostic-catalog/categories')->with('success', 'Diagnostic category updated.');
    }

    public function toggleCategory(int $id)
    {
        $model = new DiagnosticCategoryModel();
        $category = $model->find($id);
        if (! $category) return redirect()->to('/superadmin/diagnostic-catalog/categories')->with('error', 'Diagnostic category not found.');
        $model->update($id, ['status' => $category['status'] === 'active' ? 'inactive' : 'active']);
        return redirect()->back()->with('success', 'Diagnostic category status updated.');
    }

    private function readTest(): array
    {
        $category = trim((string) $this->request->getPost('category_id'));
        $turnaround = trim((string) $this->request->getPost('turnaround_minutes'));
        return [
            'category_id' => ctype_digit($category) && (int) $category > 0 ? (int) $category : null,
            'test_code' => strtoupper(trim((string) $this->request->getPost('test_code'))),
            'test_name' => trim((string) $this->request->getPost('test_name')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'test_type' => (string) $this->request->getPost('test_type'),
            'specimen_type' => trim((string) $this->request->getPost('specimen_type')) ?: null,
            'result_type' => (string) $this->request->getPost('result_type'),
            'result_unit' => trim((string) $this->request->getPost('result_unit')) ?: null,
            'reference_range' => trim((string) $this->request->getPost('reference_range')) ?: null,
            'turnaround_minutes' => $turnaround === '' ? null : (ctype_digit($turnaround) ? (int) $turnaround : -1),
            'requires_fasting' => $this->request->getPost('requires_fasting') === '1' ? 1 : 0,
            'status' => (string) $this->request->getPost('status'),
        ];
    }

    private function validateTest(array $data, ?int $exceptId = null): array
    {
        $errors = [];
        if ($data['test_code'] === '' || strlen($data['test_code']) > 50) $errors[] = 'Test code is required and must be 50 characters or fewer.';
        if ($data['test_name'] === '' || strlen($data['test_name']) > 255) $errors[] = 'Test name is required and must be 255 characters or fewer.';
        if (! in_array($data['test_type'], ['laboratory', 'imaging', 'procedure', 'other'], true)) $errors[] = 'Choose a valid test type.';
        if (! in_array($data['result_type'], ['numeric', 'text', 'qualitative', 'structured', 'report'], true)) $errors[] = 'Choose a valid result type.';
        if (! in_array($data['status'], ['active', 'inactive'], true)) $errors[] = 'Choose active or inactive status.';
        if ($data['turnaround_minutes'] !== null && $data['turnaround_minutes'] < 0) $errors[] = 'Turnaround time must be a non-negative number of minutes.';
        foreach (['specimen_type' => 100, 'result_unit' => 50, 'reference_range' => 255] as $field => $limit) {
            if (strlen((string) ($data[$field] ?? '')) > $limit) $errors[] = ucfirst(str_replace('_', ' ', $field)) . " must be {$limit} characters or fewer.";
        }
        if ($data['category_id'] !== null && ! (new DiagnosticCategoryModel())->find($data['category_id'])) $errors[] = 'Choose an existing diagnostic category.';
        $query = db_connect()->table('diagnostic_test_catalog')->where('test_code', $data['test_code']);
        if ($exceptId !== null) $query->where('id !=', $exceptId);
        if ($query->countAllResults() > 0) $errors[] = 'That test code is already in use.';
        return $errors;
    }

    private function readCategory(): array
    {
        return [
            'category_name' => trim((string) $this->request->getPost('category_name')),
            'category_code' => strtoupper(trim((string) $this->request->getPost('category_code'))),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'status' => (string) $this->request->getPost('status'),
        ];
    }

    private function validateCategory(array $data, ?int $exceptId = null): array
    {
        $errors = [];
        if ($data['category_name'] === '' || strlen($data['category_name']) > 150) $errors[] = 'Category name is required and must be 150 characters or fewer.';
        if ($data['category_code'] === '' || strlen($data['category_code']) > 50) $errors[] = 'Category code is required and must be 50 characters or fewer.';
        if (! in_array($data['status'], ['active', 'inactive'], true)) $errors[] = 'Choose active or inactive status.';
        $query = db_connect()->table('diagnostic_categories')->where('category_code', $data['category_code']);
        if ($exceptId !== null) $query->where('id !=', $exceptId);
        if ($query->countAllResults() > 0) $errors[] = 'That category code is already in use.';
        return $errors;
    }

    private function getCategories(bool $includeInactive = false): array
    {
        $model = new DiagnosticCategoryModel();
        if (! $includeInactive) $model->where('status', 'active');
        return $model->orderBy('category_name')->findAll();
    }
}
