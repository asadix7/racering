<?php


namespace App\Competition\Commands;


use App\Models\FakeMatch;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AddMatchCompetitionCommand {

    protected $user;
    protected $request;
    public function __construct(Request $request)
    {
        $this->request = $request;
    }
    public function execute($competition)
    {




        // Only the names are required; scores and winner are optional so the match
        // can be created first (bracket forms) and its result entered later.
        $data = $this->request->only(['step', 'host_name', 'guest_name']);
        $data['competition_id'] = $competition->id;

        if (trim((string) ($data['host_name'] ?? '')) === '' || trim((string) ($data['guest_name'] ?? '')) === '') {
            throw new \Exception('نام میزبان و میهمان را وارد کنید');
        }

        foreach (['host_score', 'guest_score'] as $key) {
            $score = $this->request->get($key);
            $data[$key] = ($score === null || trim((string) $score) === '') ? null : (int) $score;
        }

        $winner = $this->request->get('winner');
        if ($data['host_score'] !== null && $data['guest_score'] !== null && $data['host_score'] !== $data['guest_score']) {
            $winner = $data['host_score'] > $data['guest_score'] ? 'host' : 'guest';
        }

        if ($winner === 'host') {
            $data['winner'] = $data['host_name'];
        } elseif ($winner === 'guest') {
            $data['winner'] = $data['guest_name'];
        } elseif ($winner === 'tie') {
            $data['winner'] = 'tie';
        } else {
            $data['winner'] = null;
        }

        $data['status']  = $data['winner'] === null ? 1 : 5;
        $data['end_at']  = $data['winner'] === null ? null : Carbon::now();

        $id = $this->request->get('id');
        if ($id) {
            $match = FakeMatch::where('competition_id', $competition->id)->findOrFail($id);
            unset($data['step']); // keep the match in its original step
            $match->update($data);
        } else {
            $match = FakeMatch::create($data);
        }

        $results = [
            'ok'     => true,
            'msg'    => $id ? 'نتیجه با موفقیت ثبت شد' : 'مسابقه با موفقیت ساخته شد',
            'result' => $match,
        ];
        return $results;
    }

}