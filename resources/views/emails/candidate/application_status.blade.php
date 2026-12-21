<x-mail::message>
<div style="text-align: center; margin-bottom: 25px;">
    <img src="{{ \App\Support\EmailDeliverability::logoUrl() }}" alt="Vedanta Placement Agency" style="height: 60px; max-width: 100%;">
</div>

# Application Status Update

Dear {{ $application->candidate->name }},

There is an update regarding your application for the **{{ $application->jobPost->title }}** position at **{{ $application->jobPost->school_name }}**.

@php
    $statusDisplayLabel = match ($application->status) {
        'applied' => 'New (Applied)',
        'interviewed' => 'Shortlisted (Scheduled Interview)',
        'shortlisted' => 'Forwarded to School',
        'hold' => 'On Hold',
        'hired' => 'Selected (Hired)',
        'rejected' => 'Rejected',
        default => ucfirst($application->status),
    };
@endphp

Your application status is now: **{{ $statusDisplayLabel }}**

@if($application->status === 'interviewed')
Congratulations! You have been shortlisted for a scheduled interview. Please check the interview details below (or in your dashboard) and be prepared on time.
@elseif($application->status === 'shortlisted')
Your application and CV have been forwarded to the school for review. The school will assess your profile and let us know whether you have been shortlisted.

Weâ€™ll share the schoolâ€™s decision with you by email as soon as we receive it. Thank you for your patience and interest in this opportunity.
@elseif($application->status === 'hired')
Congratulations! You have been selected for this position. Please check your dashboard for further instructions and service charge details.
@elseif($application->status === 'rejected')
Unfortunately, the school has decided to move forward with other candidates at this time. Don't worry, your remaining opportunities are still valid for other roles!
@elseif($application->status === 'hold')
Your application for this position has been placed on hold by the recruitment team. We will notify you once there are further developments. In the meantime, you can continue exploring and applying to other open positions!
@endif

@if($application->remarks)
<x-mail::panel>
**Additional Remarks:**  
{{ $application->remarks }}
</x-mail::panel>
@endif

@if($application->interview_date)
<x-mail::panel>
### Interview Details
**Date & Time:** {{ \Carbon\Carbon::parse($application->interview_date)->format('M d, Y h:i A') }}
@if($application->interview_link)
**Meeting Link / Location:** {{ $application->interview_link }}
@endif
</x-mail::panel>
@endif

<x-mail::button :url="route('candidate.applications.index')" color="success">
View Applications
</x-mail::button>

<x-mail::panel>
### Contact Us
**Vedanta Placement Agency**  
Career Point Building, 2nd floor,  
Patna, 800001, Bihar

**Website:** [vedantaplacementagency.in](https://vedantaplacementagency.in)  
**Email:** info@vedantaplacementagency.in  
**Phone:** +91-7070938975
</x-mail::panel>

Best regards,<br>
**The Vedanta Team**
</x-mail::message>
