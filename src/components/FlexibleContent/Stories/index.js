"use client";

import { useEffect, useRef } from "react";
import { gsap } from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import Button from "@/components/Button";
import Container from "../../Container";
import formatSectionLabel from '@/lib/formatSectionLabel';
import { proxyImageUrl } from '@/lib/proxyImage';

gsap.registerPlugin(ScrollTrigger);

const Stories = ({ data }) => {
    const titleRef = useRef([]);
    const ctaRef = useRef([]);

    const { stories, sectionLabel } = data;

    // GSAP animations
    useEffect(() => {
        const tl = gsap.timeline();
        tl.to(titleRef.current, {
            x: 0,
            opacity: 1,
            duration: 2,
            ease: 'power4.out',
            stagger: 0.1,
            scrollTrigger: {
                trigger: titleRef.current,
                start: 'top 90%',
                scrub: 1.5,
                invalidateOnRefresh: true
            },
        })
        .to(ctaRef.current, {
            opacity: 1,
            y: 0,
            duration: 1,
            ease: 'power4.out',
            stagger: 0.1,
            scrollTrigger: {
                trigger: ctaRef.current,
                start: 'top 90%',
                end: 'top 75%',
                scrub: 1.5,
                invalidateOnRefresh: true
            },
        });

        return () => {
            ScrollTrigger.getAll().forEach(trigger => trigger.kill());
        };
    }, []);

    return (
        <Container id={sectionLabel ? formatSectionLabel(sectionLabel) : undefined} className="py-20">
            <div className="flex flex-col items-center text-center">
                <h2 ref={titleRef} className="uppercase tracking-widest text:lg md:text-xl 2xl:mb-8 text-center font-medium opacity-0 translate-x-full">Stories</h2>
            </div>

            {/* CTA Grid */}
            {stories?.length > 0 &&
                <div className="grid grid-cols-1 md:grid-cols-2 gap-8 mt-12">
                    {stories.filter(Boolean).map((story, index) => {
                        const { title, content, featuredImage, uri, slug, story: storyFields } = story;
                        const cardExcerpt = storyFields?.cardExcerpt;
                        const href = slug ? `/stories/${slug}` : (uri || '/news');
                        return (
                            <div key={story.databaseId || story.id || index} ref={el => ctaRef.current[index] = el} className="relative overflow-hidden rounded-3xl group p-8 2xl:p-12 opacity-0 translate-y-20 min-h-[500px]">
                                {featuredImage?.node?.mediaItemUrl && (
                                    <>
                                        <div
                                            className="absolute inset-0 bg-cover bg-center transition-transform duration-300 group-hover:scale-110"
                                            style={{
                                                backgroundImage: `url(${proxyImageUrl(featuredImage.node.mediaItemUrl)})`,
                                            }}
                                            role="img"
                                            aria-label={featuredImage.node.altText || title || ""}
                                        />
                                        <div className="absolute inset-0 bg-black/50" />
                                    </>
                                )}
                                <div className="relative z-10 flex flex-col justify-end h-full">
                                    <div>
                                        {title && <h3 className="text-3xl md:text-5xl/13 2xl:text-6xl text-white mb-6">{title}</h3>}
                                        {(cardExcerpt || content) && <div className="text-white mb-8 text-base md:text-xl" dangerouslySetInnerHTML={{ __html: cardExcerpt || `${content.split(' ').slice(0, 20).join(' ')} ...` }} />}
                                    </div>
                                    <Button href={href} variant="light">
                                        Read more
                                    </Button>
                                </div>
                            </div>
                        )
                    })}
                </div>
            }
        </Container>
    )
};

export default Stories;
