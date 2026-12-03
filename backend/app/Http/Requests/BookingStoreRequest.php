<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BookingStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'room_type_id' => ['required', 'integer', 'exists:room_types,id'],
            'check_in_date' => ['required', 'date', 'after_or_equal:today'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'adults' => ['required', 'integer', 'min:1', 'max:8'],
            'children' => ['nullable', 'integer', 'min:0', 'max:6'],
            'rooms_count' => ['nullable', 'integer', 'min:1', 'max:5'],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'rate_plan_code' => ['nullable', 'string', 'max:40'],
            'source' => ['nullable', 'in:direct_web,front_desk_walkin,corporate,booking_com,expedia'],
            'extras' => ['nullable', 'array'],
            'extras.*' => ['string', 'in:breakfast,airport_pickup,spa_credit,late_checkout_guarantee'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
            'corporate_account' => ['nullable', 'string', 'max:160'],
            'confirm_immediately' => ['nullable', 'boolean'],
            'guest' => ['required', 'array'],
            'guest.first_name' => ['required', 'string', 'max:100'],
            'guest.last_name' => ['required', 'string', 'max:100'],
            'guest.email' => ['required', 'email', 'max:255'],
            'guest.phone' => ['nullable', 'string', 'max:40'],
            'guest.nationality' => ['nullable', 'string', 'max:80'],
            'guest.corporate_account_name' => ['nullable', 'string', 'max:160'],
        ];
    }
}
