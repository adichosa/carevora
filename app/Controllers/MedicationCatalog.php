<?php
namespace App\Controllers;

use App\Models\MedicationCatalogModel;
use App\Models\MedicationActiveIngredientModel;
use App\Models\MedicationFormulationModel;
use App\Models\MedicationBrandModel;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class MedicationCatalog extends BaseController
{
    public function index()
    {
        $search = trim((string) $this->request->getGet('search'));
        $status = trim((string) $this->request->getGet('status'));
        $therapeuticClass = trim((string) $this->request->getGet('class'));
        $model = new MedicationCatalogModel();
        if ($search !== '') {
            $model->groupStart()
                ->like('generic_name', $search)
                ->orLike('description', $search)
                ->orLike('therapeutic_class', $search)
                ->orLike('atc_code', $search)
                ->groupEnd();
        }
        if (in_array($status, ['active', 'inactive'], true)) $model->where('catalog_status', $status);
        if ($therapeuticClass !== '') $model->where('therapeutic_class', $therapeuticClass);
        $classes = db_connect()->table('medication_catalog')->distinct()->select('therapeutic_class')->where('therapeutic_class IS NOT NULL', null, false)->where('therapeutic_class !=', '')->orderBy('therapeutic_class')->get()->getResultArray();
        return view('medication_catalog/index', ['title'=>'Medication catalog','medicines'=>$model->orderBy('generic_name')->paginate(20),'pager'=>$model->pager,'search'=>$search,'status'=>$status,'therapeuticClass'=>$therapeuticClass,'classes'=>$classes]);
    }

    public function new() { return view('medication_catalog/form', ['title'=>'Add generic medicine','medicine'=>null]); }

    public function create()
    {
        $data = $this->readMedicine();
        if ($data['generic_name'] === '' || strlen($data['generic_name']) > 255) return redirect()->back()->withInput()->with('error','Generic name is required (255 characters maximum).');
        (new MedicationCatalogModel())->insert($data);
        return redirect()->to('/superadmin/medication-catalog')->with('success','Generic medicine added.');
    }

    public function show(int $id)
    {
        $med = (new MedicationCatalogModel())->find($id);
        if (!$med) return redirect()->to('/superadmin/medication-catalog')->with('error','Medicine not found.');
        $db=db_connect();
        $forms=$db->table('medication_formulations f')->select('f.*, (SELECT GROUP_CONCAT(CONCAT(i.ingredient_name, " ", fi.ingredient_amount, " ", fi.amount_unit) SEPARATOR ", ") FROM medication_formulation_ingredients fi JOIN medication_active_ingredients i ON i.id=fi.ingredient_id WHERE fi.formulation_id=f.id) AS ingredients')->where('f.medication_id',$id)->orderBy('f.dosage_form')->get()->getResultArray();
        foreach($forms as &$f) $f['brands']=$db->table('medication_brand_formulations bf')->select('bf.id AS association_id,bf.status AS association_status,b.brand_name,b.manufacturer')->join('medication_brands b','b.id=bf.brand_id')->where('bf.formulation_id',$f['id'])->get()->getResultArray(); unset($f);
        return view('medication_catalog/show',['title'=>$med['generic_name'],'medicine'=>$med,'formulations'=>$forms,'ingredients'=>(new MedicationActiveIngredientModel())->where('status','active')->orderBy('ingredient_name')->findAll(),'brands'=>(new MedicationBrandModel())->where('status','active')->orderBy('brand_name')->findAll()]);
    }

    public function addFormulation(int $id)
    {
        if (!(new MedicationCatalogModel())->find($id)) return redirect()->to('/superadmin/medication-catalog')->with('error','Medicine not found.');
        $data=['medication_id'=>$id,'dosage_form'=>trim((string)$this->request->getPost('dosage_form')),'strength'=>trim((string)$this->request->getPost('strength'))?:null,'route'=>trim((string)$this->request->getPost('route')),'release_type'=>trim((string)$this->request->getPost('release_type'))?:null,'packaging_description'=>trim((string)$this->request->getPost('packaging_description'))?:null,'status'=>'active'];
        if (!$data['dosage_form'] || !$data['route']) return redirect()->back()->withInput()->with('error','Dosage form and route are required.');
        (new MedicationFormulationModel())->insert($data);
        return redirect()->to('/superadmin/medication-catalog/'.$id)->with('success','Formulation added.');
    }

    public function addIngredient(int $id)
    {
        $form=db_connect()->table('medication_formulations')->where('id',$id)->get()->getRowArray();
        $ingredient=(int)$this->request->getPost('ingredient_id'); $amount=trim((string)$this->request->getPost('ingredient_amount')); $unit=trim((string)$this->request->getPost('amount_unit'));
        if (!$form || !$ingredient || !is_numeric($amount) || (float)$amount<=0 || !$unit) return redirect()->back()->with('error','Choose a formulation and ingredient and enter a positive amount and unit.');
        try { db_connect()->table('medication_formulation_ingredients')->insert(['formulation_id'=>$id,'ingredient_id'=>$ingredient,'ingredient_amount'=>$amount,'amount_unit'=>$unit,'created_at'=>date('Y-m-d H:i:s')]); }
        catch(Throwable $e) { return redirect()->back()->with('error','Ingredient is already associated or the selection is invalid.'); }
        return redirect()->to('/superadmin/medication-catalog/'.$form['medication_id'])->with('success','Active ingredient added.');
    }

    public function addBrand(int $id)
    {
        $form=db_connect()->table('medication_formulations')->where('id',$id)->get()->getRowArray(); $brand=(int)$this->request->getPost('brand_id');
        if (!$form || !(new MedicationBrandModel())->find($brand)) return redirect()->back()->with('error','Choose a valid brand.');
        try { db_connect()->table('medication_brand_formulations')->insert(['brand_id'=>$brand,'formulation_id'=>$id,'product_code'=>trim((string)$this->request->getPost('product_code'))?:null,'status'=>'active','created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')]); }
        catch(Throwable $e) { return redirect()->back()->with('error','That brand is already linked to this formulation.'); }
        return redirect()->to('/superadmin/medication-catalog/'.$form['medication_id'])->with('success','Brand linked to formulation.');
    }

    public function toggle(int $id)
    {
        $table=(string)$this->request->getPost('table'); $key=(int)$this->request->getPost('id');
        $allowed=['medication_catalog'=>['catalog_status','/superadmin/medication-catalog'],'medication_formulations'=>['status','/superadmin/medication-catalog/'],'medication_active_ingredients'=>['status','/superadmin/medication-catalog/ingredients'],'medication_brands'=>['status','/superadmin/medication-catalog/brands'],'medication_brand_formulations'=>['status','/superadmin/medication-catalog/']];
        if (!isset($allowed[$table])) return redirect()->back(); [$column,$url]=$allowed[$table]; $row=db_connect()->table($table)->where('id',$key)->get()->getRowArray();
        if ($row) db_connect()->table($table)->where('id',$key)->update([$column=>$row[$column]==='active'?'inactive':'active','updated_at'=>date('Y-m-d H:i:s')]);
        if (in_array($table,['medication_formulations','medication_brand_formulations'],true)) { $f=db_connect()->table('medication_formulations')->where('id',$table==='medication_formulations'?$key:($row['formulation_id']??0))->get()->getRowArray(); $url='/superadmin/medication-catalog/'.($f['medication_id']??$id); }
        return redirect()->to($url)->with('success','Catalog status updated.');
    }

    public function ingredients()
    {
        $search = trim((string) $this->request->getGet('search'));
        $model = new MedicationActiveIngredientModel();
        if ($search !== '') $model->groupStart()->like('ingredient_name', $search)->orLike('standardized_name', $search)->orLike('ingredient_code', $search)->orLike('description', $search)->groupEnd();
        return view('medication_catalog/reference_index', ['title' => 'Active ingredients', 'kind' => 'ingredient', 'rows' => $model->orderBy('ingredient_name')->findAll(), 'search' => $search]);
    }
    public function newIngredient() { return view('medication_catalog/reference_form',['title'=>'Add active ingredient','kind'=>'ingredient']); }
    public function createIngredient() { $d=['ingredient_name'=>trim((string)$this->request->getPost('name')),'standardized_name'=>trim((string)$this->request->getPost('standardized_name'))?:null,'ingredient_code'=>trim((string)$this->request->getPost('code'))?:null,'description'=>trim((string)$this->request->getPost('description'))?:null,'status'=>'active']; if (!$d['ingredient_name']) return redirect()->back()->withInput()->with('error','Ingredient name is required.'); (new MedicationActiveIngredientModel())->insert($d); return redirect()->to('/superadmin/medication-catalog/ingredients')->with('success','Ingredient added.'); }
    public function brands()
    {
        $search = trim((string) $this->request->getGet('search'));
        $model = new MedicationBrandModel();
        if ($search !== '') $model->groupStart()->like('brand_name', $search)->orLike('manufacturer', $search)->orLike('country_of_origin', $search)->orLike('description', $search)->groupEnd();
        return view('medication_catalog/reference_index', ['title' => 'Medication brands', 'kind' => 'brand', 'rows' => $model->orderBy('brand_name')->findAll(), 'search' => $search]);
    }
    public function newBrand() { return view('medication_catalog/reference_form',['title'=>'Add medication brand','kind'=>'brand']); }
    public function createBrand() { $d=['brand_name'=>trim((string)$this->request->getPost('name')),'manufacturer'=>trim((string)$this->request->getPost('manufacturer'))?:null,'country_of_origin'=>trim((string)$this->request->getPost('country'))?:null,'description'=>trim((string)$this->request->getPost('description'))?:null,'status'=>'active']; if (!$d['brand_name']) return redirect()->back()->withInput()->with('error','Brand name is required.'); (new MedicationBrandModel())->insert($d); return redirect()->to('/superadmin/medication-catalog/brands')->with('success','Brand added.'); }

    public function search(): ResponseInterface
    {
        $q=trim((string)$this->request->getGet('q')); if (strlen($q)<2) return $this->response->setJSON([]);
        $rows=db_connect()->table('medication_catalog m')->select('m.id medication_id,m.generic_name,f.id formulation_id,f.dosage_form,f.strength,f.route,f.release_type')->join('medication_formulations f','f.medication_id=m.id AND f.status="active"')->where('m.catalog_status','active')->groupStart()->like('m.generic_name',$q)->orLike('f.strength',$q)->groupEnd()->orderBy('m.generic_name')->limit(30)->get()->getResultArray();
        foreach($rows as &$r){$r['ingredients']=db_connect()->table('medication_formulation_ingredients fi')->select('i.id ingredient_id,i.ingredient_name,i.standardized_name,i.ingredient_code,fi.ingredient_amount,fi.amount_unit')->join('medication_active_ingredients i','i.id=fi.ingredient_id AND i.status="active"')->where('fi.formulation_id',$r['formulation_id'])->get()->getResultArray();$r['brands']=db_connect()->table('medication_brand_formulations bf')->select('bf.id brand_formulation_id,b.brand_name')->join('medication_brands b','b.id=bf.brand_id AND b.status="active"')->where('bf.formulation_id',$r['formulation_id'])->where('bf.status','active')->get()->getResultArray();} unset($r);
        return $this->response->setJSON($rows);
    }

    private function readMedicine(): array { return ['generic_name'=>trim((string)$this->request->getPost('generic_name')),'description'=>trim((string)$this->request->getPost('description'))?:null,'therapeutic_class'=>trim((string)$this->request->getPost('therapeutic_class'))?:null,'atc_code'=>trim((string)$this->request->getPost('atc_code'))?:null,'catalog_status'=>'active']; }
}
