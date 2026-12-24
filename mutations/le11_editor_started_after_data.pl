# The definition form: the column editor is asked for in define_after_data(), not when the textarea is printed.
s~new \\profilefield_repeatable\\form\\schema_textarea\(~new \\MoodleQuickForm_textarea(~;
s~(column_editor::attributes\(\$usage, \$this->pattern_available\(\)\)\);)~$1\n        \\local_repeatable\\form\\column_editor::init_js();~;
