<?php

namespace Paymenter\Extensions\Others\BloxentAnswers;

use DomainException;

/** Something that cannot be. The message is a word of ours, or a sentence for the owner. */
class Refused extends DomainException {}
