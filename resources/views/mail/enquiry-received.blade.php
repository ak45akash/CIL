New enquiry from the CIL India website

Subject: {{ $enquiry->topicLabel() }}
Name: {{ $enquiry->name }}
Email: {{ $enquiry->email }}
Phone: {{ $enquiry->phone ?: '-' }}
Company: {{ $enquiry->company ?: '-' }}

{{ $enquiry->message }}

View in the admin: {{ \App\Filament\Resources\Enquiries\EnquiryResource::getUrl('view', ['record' => $enquiry]) }}
