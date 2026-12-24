# widget_html: the module is asked for while the form is defined, not when it is printed.
s~\n\s+\$this->widget->init_js\([^\n]+\n~\n~;
s~(\$this->prepareinput = \$prepareinput;)~$1\n        \$widget->init_js(\$ids, \$readonly);~;
