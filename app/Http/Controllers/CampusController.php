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
        return $this->json(['name'=>'Mystery Campus AR API','endpoints'=>['GET /api/info','GET /api/missions','GET /api/missions/{id}','POST /api/missions','PUT /api/missions/{id}','PATCH /api/missions/{id}','DELETE /api/missions/{id}','GET /api/progress','POST /api/progress','POST /api/feedback']]);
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

    // Only HTTPS (or local loopback development) may carry the admin token.
    private function missionWriteGuard(Request $request): ?JsonResponse
    {
        $local = app()->environment('local')
            && in_array($request->getHost(), ['localhost', '127.0.0.1', '::1', '[::1]'], true)
            && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true);
        if (!$request->isSecure() && !$local) {
            return $this->json(['error' => 'HTTPS wajib untuk operasi admin'], 403);
        }
        $expected = config('mysterycampus.admin_token');
        if (!is_string($expected) || strlen($expected) < 32) {
            return $this->json(['error' => 'Token admin belum dikonfigurasi'], 503);
        }
        $provided = $request->bearerToken();
        if (!is_string($provided) || !hash_equals($expected, $provided)) {
            return $this->json(['error' => 'Token admin tidak valid'], 401);
        }
        return null;
    }

    private function missionRecord($mission): array
    {
        return ['id' => (int) $mission->id, 'title' => $mission->title,
            'zone' => $mission->zone, 'icon' => $mission->icon,
            'description' => $mission->description];
    }

    private function missionRules(bool $partial = false): array
    {
        $required = $partial ? 'sometimes|required' : 'required';
        return ['title' => $required.'|string|max:255',
            'zone' => $required.'|string|max:255',
            'icon' => $required.'|string|max:16',
            'description' => $required.'|string|max:10000'];
    }

    public function showMission(string $id): JsonResponse
    {
        $mission = DB::table('mc_missions')->where('id', $id)->first();
        if (!$mission) return $this->json(['error' => 'Misi tidak ditemukan'], 404);
        return $this->json($this->missionRecord($mission));
    }

    public function storeMission(Request $request): JsonResponse
    {
        if ($denied = $this->missionWriteGuard($request)) return $denied;
        $rules = ['id' => 'required|integer|min:1|max:2147483647|unique:mc_missions,id'] + $this->missionRules();
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) return $this->json(['error' => 'Data misi tidak valid', 'errors' => $v->errors()], 422);
        $data = $v->validated();
        $data['id'] = (int) $data['id'];
        try {
            DB::table('mc_missions')->insert($data);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            return $this->json(['error' => 'ID misi sudah digunakan'], 409);
        }
        return $this->json($this->missionRecord((object) $data), 201);
    }

    public function updateMission(Request $request, string $id): JsonResponse
    {
        if ($denied = $this->missionWriteGuard($request)) return $denied;
        $rules = $this->missionRules($request->isMethod('patch')) + ['id' => 'prohibited'];
        $v = Validator::make($request->all(), $rules);
        if ($v->fails()) return $this->json(['error' => 'Data misi tidak valid', 'errors' => $v->errors()], 422);
        $data = $v->validated();
        if (!$data) return $this->json(['error' => 'Tidak ada data untuk diperbarui'], 422);
        return DB::transaction(function () use ($id, $data) {
            $mission = DB::table('mc_missions')->where('id', $id)->lockForUpdate()->first();
            if (!$mission) return $this->json(['error' => 'Misi tidak ditemukan'], 404);
            DB::table('mc_missions')->where('id', $id)->update($data);
            return $this->json($this->missionRecord((object) array_merge((array) $mission, $data)));
        });
    }

    public function destroyMission(Request $request, string $id): JsonResponse
    {
        if ($denied = $this->missionWriteGuard($request)) return $denied;
        return DB::transaction(function () use ($id) {
            $mission = DB::table('mc_missions')->where('id', $id)->lockForUpdate()->first();
            if (!$mission) return $this->json(['error' => 'Misi tidak ditemukan'], 404);
            // Prevent loss of real user progress through the original cascading FK.
            if (DB::table('mc_progress')->where('mission_id', $id)->exists()) {
                return $this->json(['error' => 'Misi memiliki progres pengguna dan tidak boleh dihapus'], 409);
            }
            DB::table('mc_missions')->where('id', $id)->delete();
            return $this->json(['message' => 'Misi berhasil dihapus', 'id' => (int) $id]);
        });
    }
}
