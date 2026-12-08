<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
class CampusController
{
    private function json(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status, ['Cache-Control' => 'no-store']);
    }
    private function sessionId(Request $request): ?string
    {
        $id = $request->header('X-Session-ID');
        return is_string($id) && preg_match('/\A[a-zA-Z0-9-]{10,80}\z/', $id) ? hash('sha256', $id) : null;
    }
    public function index(): JsonResponse
    {
        return $this->json(['name'=>'Mystery Campus AR API','endpoints'=>['GET /api/info','GET /api/missions','GET /api/progress','POST /api/progress','POST /api/feedback']]);
    }
    public function info(): JsonResponse
    {
        return $this->json(['name'=>'Mystery Campus AR','version'=>'1.0','apkAvailable'=>is_file(public_path('MysteryCampusAR.apk'))]);
    }
    public function missions(): JsonResponse
    {
        return $this->json(DB::table('mc_missions')->orderBy('id')->get(['id','title','zone','icon','description'])->map(fn ($m) => ['id'=>(int)$m->id,'title'=>$m->title,'zone'=>$m->zone,'icon'=>$m->icon,'description'=>$m->description])->all());
    }
    private function completed(?string $id): array
    {
        return $id === null ? [] : DB::table('mc_progress')->where('session_hash',$id)->orderBy('mission_id')->pluck('mission_id')->map(fn ($v)=>(int)$v)->all();
    }
    public function progress(Request $request): JsonResponse
    {
        return $this->json(['completed'=>$this->completed($this->sessionId($request))]);
    }
    public function updateProgress(Request $request): JsonResponse
    {
        $id = $this->sessionId($request);
        if ($id === null) return $this->json(['error'=>'Session ID tidak valid'],422);
        $v = Validator::make($request->all(), ['id'=>'required|integer|exists:mc_missions,id','completed'=>'required|boolean']);
        if ($v->fails()) return $this->json(['error'=>'Data misi tidak valid','errors'=>$v->errors()],422);
        $data=$v->validated(); $mission=(int)$data['id'];
        if ($request->boolean('completed')) {
            DB::table('mc_progress')->upsert([['session_hash'=>$id,'mission_id'=>$mission,'created_at'=>now(),'updated_at'=>now()]],['session_hash','mission_id'],['updated_at']);
        } else {
            DB::table('mc_progress')->where('session_hash',$id)->where('mission_id',$mission)->delete();
        }
        return $this->json(['completed'=>$this->completed($id)]);
    }
    public function feedback(Request $request): JsonResponse
    {
        $v=Validator::make($request->all(), ['name'=>'required|string|max:100','message'=>'required|string|max:1000']);
        if ($v->fails()) return $this->json(['error'=>'Isi nama dan pesan dengan benar','errors'=>$v->errors()],422);
        $data=$v->validated();
        DB::table('mc_feedback')->insert(['name'=>$data['name'],'message'=>$data['message'],'created_at'=>now(),'updated_at'=>now()]);
        return $this->json(['message'=>'Pesan berhasil disimpan'],201);
    }
}
