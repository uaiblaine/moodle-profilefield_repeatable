# edit_load_user_data(): a raw-stored value reaches the form without its mask.
s~encode\(\$this->get_validator\(\)->for_editing\(\$payload\)\);~encode(\$payload);~s;
