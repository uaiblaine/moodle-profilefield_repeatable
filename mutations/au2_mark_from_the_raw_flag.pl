# Mark the field as required for everybody.
s/return \$this->is_required\(\) && .*?;/return \$this->is_required();/s;
