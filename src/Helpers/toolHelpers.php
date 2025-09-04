<?php

use Wowdash\Model\Lookup;
use Wowdash\Models\EmailCrediential;
use Wowdash\Models\OnlineMail;
use Wowdash\Models\User;

// helpers functions for tool login

function tool_has_role(...$roleName)
{
    $user = User::find(auth()->id());
    
    if ($user) {
        foreach ($roleName as $checkRole) {
            if ($user->hasRole($checkRole)) {
                return true;
            }
        }
    }
    
    return false;
}

// function tool_auth($key = null)
// {
//     $user = User::find(auth()->id());
//     if ($user) {
//         return $key ? $user->$key : $user;
//     }
//     return false;
// }

function formatLeisureTime($min)
{
    $hr = floor($min / 60);
    $day = floor($hr / 24);
    $remaining_hr = floor($hr % 24);
    $remaining_m = floor($min % 60);
    if ($day > 0) {
        return "{$day}d {$remaining_hr}h {$remaining_m}m";
    }
    if ($hr > 0) {
        return "{$hr}h {$remaining_m}m";
    }
    return floor($min) . 'm';
}

function task_status($status_name = null, $key = null)
{
    if ($status_name === null) {
        $statuses = \Wowdash\Models\Lookup::query()->where('code', 'status')->where('is_deleted', 0)->orderBy('sequence_num')->get();
        throw_if($statuses->isEmpty(), new \Exception('Please run seeder before using task status'));
        return $statuses;
    }
    $status = \Wowdash\Models\Lookup::query()->where('code', 'status')->where('is_deleted', 0)->where('value', $status_name)->first();
    if (!$status) return null;
    return $key ? $status->$key : $status;
}

function tool_lookup($value, $code, $key = null)
{
    $status = Lookup::query()->where('code', $code)
        ->where('value', $value)
        ->where('is_deleted', 0);

    if ($key) return $status->value($key);

    return $status->first();
}


//Generate unique slug
function generateUniqueSlug($id) {
    return base_convert($id, 10, 16);
}

//Decrypt slug

function decryptSlug($slug) {
    return base_convert($slug, 16, 10);
}

function replyEmailFromNew($emailTo, $task_id = null, $mailbox = 'callsupportzeus')
{
    $platform = OnlineMail::query()->where('from_email', $emailTo)
        ->when($task_id, function($query) use($task_id){
            $query->where('task_id', $task_id);
        })
        ->latest()->value('mail_platform');

    if($platform) {
        $mailbox = EmailCrediential::query()->where('name', $platform)->value('email');
    }
    return "$mailbox@datatrax.net";
}

function replyEmailFrom($emailTo, $fallbackDomain = 'callsupportzeus')
{
    $domain = @explode('@', $emailTo)[0];
    $registeredDomains = ['callsupport', 'callsupportzeus'];
    if(in_array($domain, $registeredDomains)) {
        return strpos($domain, 'zeus') !== false ? "callsupportzeus@datatrax.net" : "callsupport@datatrax.net";
    }
    return "$fallbackDomain@datatrax.net";
}

function zeus_dtx($uClient, $zues, $dtx)
{
    $email = is_string($uClient) ? $uClient : $uClient->email;
    return replyEmailFrom($email) == 'callsupportzeus@datatrax.net' ? $zues : $dtx;
}