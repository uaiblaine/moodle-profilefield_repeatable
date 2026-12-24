# The definition form: the column editor is asked for in define_after_data(), not when the textarea is printed.
s~new \\profilefield_repeatable\\form\\schema_textarea\(\s*'param1',\s*(get_string\([^;]*?\)),\s*(\\local_repeatable\\form\\column_editor::element_attributes\(\))\s*\)\);~'textarea', 'param1', $1, $2);~s;
s~(column_editor::attributes\(\$usage, \$this->pattern_available\(\)\)\);)~$1\n        \\local_repeatable\\form\\column_editor::init_js();~;
