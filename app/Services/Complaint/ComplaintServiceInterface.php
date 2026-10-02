<?php

namespace App\Services\Complaint;

use App\Models\Competition\Competition;
use App\Models\User;
use Illuminate\Http\Request;

interface ComplaintServiceInterface
{
    public function createComplaint(array $data);
    public function getComplaints(Request $request, User $user);
    public function updateComplaintStatus(int $complaintId, int $status);
    public function getComplaintById(int $complaintId, User $user);

    public function canComplaint(Competition $competition, $match);
    public function allStatus();
}
