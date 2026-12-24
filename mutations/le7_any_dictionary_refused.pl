# fits_sign_up(): an any-code column, which takes text, keeps the field off the form too.
s~return !in_array\(schema::MODE_DICTIONARY, (array_column\([^\n]+?'mode'\)), true\);~return !array_filter($1, [schema::class, 'is_dictionary_mode']);~;
