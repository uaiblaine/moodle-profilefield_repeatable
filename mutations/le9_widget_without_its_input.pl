# widget_html::accept(): the table is printed after the form removed its input.
s~if \(!\(\$this->hasinput\)\(\)\)~if (false)~;
