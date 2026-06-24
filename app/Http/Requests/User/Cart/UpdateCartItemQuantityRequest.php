<?php

namespace App\Http\Requests\User\Cart;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCartItemQuantityRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
       public function rules(): array
    {
        return [
            'quantity' => 'required|integer|min:1|max:999'
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $quantity = $this->input('quantity');
            if (is_null($quantity)) {
                return;
            }

            $cartItemId = $this->route('cartItemId');
            $user = $this->user();

            if ($user && $cartItemId) {
                $cartItem = \App\Models\CartItem::whereHas('cart', function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                })->find($cartItemId);

                if ($cartItem && $cartItem->product) {
                    $minOrderQty = $cartItem->product->minimum_order_quantity ?? 1;
                    if ($quantity < $minOrderQty) {
                        $validator->errors()->add(
                            'quantity',
                            __('validation.quantity_min_product', ['min' => $minOrderQty])
                        );
                    }
                }
            }
        });
    }


    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quantity.required' => __('validation.quantity_required'),
            'quantity.integer' => __('validation.quantity_integer'),
            'quantity.min' => __('validation.quantity_min'),
            'quantity.max' => __('validation.quantity_max')
        ];
    }
}
