<?php

return [
    'required' => 'The :attribute field is required.',
    'required_without' => 'The :attribute field is required when :values is not present.',
    'string' => 'The :attribute must be a string.', 'min' => ['string' => 'The :attribute must be at least :min characters.'],
    'max' => ['string' => 'The :attribute may not be greater than :max characters.'],
    'confirmed' => 'The :attribute confirmation does not match.', 'unique' => 'The :attribute has already been taken.',
    'attributes' => ['username' => 'username', 'mobile' => 'mobile', 'password' => 'password', 'password_confirmation' => 'password confirmation', 'identity' => 'username or mobile'],
];
