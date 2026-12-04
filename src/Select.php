<?php

namespace Acidtumbleweed\PhpxeBulma;

/**
 * <bulma-select name="x" options="{options}" selected="{value}" />
 * Its selected attribute names the chosen option's value, so it never becomes is-selected on the wrapper.
 */
final class Select extends Modifiers
{
    protected const NOT_FLAGS = ['selected'];
}
