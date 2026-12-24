# edit_field_add(): the widget is not told that the field is locked.
s~\$this->is_read_only\(\),\n(\s+fn\(\): bool => \$this->prepare_input)~false,\n$1~;
